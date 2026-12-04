<?php

declare(strict_types=1);

$brokers = getenv('KAFKA_BROKERS') ?: 'localhost:9092';
$topicName = getenv('KAFKA_PROBE_TOPIC') ?: 'platform.probe.v1';
$probeId = bin2hex(random_bytes(8));

$producerConfig = new RdKafka\Conf();
$producerConfig->set('metadata.broker.list', $brokers);
$producer = new RdKafka\Producer($producerConfig);
$producer->newTopic($topicName)->produce(RD_KAFKA_PARTITION_UA, 0, json_encode([
    'event_id' => $probeId,
    'type' => $topicName,
    'schema_version' => 1,
    'tenant_id' => 'local-probe',
    'aggregate_id' => $probeId,
    'occurred_at' => gmdate('Y-m-d\TH:i:s\Z'),
    'correlation_id' => $probeId,
    'causation_id' => $probeId,
    'payload' => ['probe_id' => $probeId],
], JSON_THROW_ON_ERROR));

if ($producer->flush(5000) !== RD_KAFKA_RESP_ERR_NO_ERROR) {
    fwrite(STDERR, "Kafka producer did not flush successfully.\n");
    exit(1);
}

$consumerConfig = new RdKafka\Conf();
$consumerConfig->set('metadata.broker.list', $brokers);
$consumerConfig->set('group.id', 'platform-probe-'.$probeId);
$consumerConfig->set('auto.offset.reset', 'earliest');
$consumer = new RdKafka\KafkaConsumer($consumerConfig);
$consumer->subscribe([$topicName]);

$deadline = microtime(true) + 5;
while (microtime(true) < $deadline) {
    $message = $consumer->consume(1000);
    if ($message->err === RD_KAFKA_RESP_ERR__TIMED_OUT) {
        continue;
    }
    if ($message->err !== RD_KAFKA_RESP_ERR_NO_ERROR) {
        fwrite(STDERR, $message->errstr()."\n");
        exit(1);
    }

    $event = json_decode($message->payload, true, 512, JSON_THROW_ON_ERROR);
    if (($event['event_id'] ?? null) === $probeId) {
        $consumer->close();
        printf("Kafka round-trip passed for %s\n", $probeId);
        exit(0);
    }
}

$consumer->close();
fwrite(STDERR, "Timed out waiting for the produced probe event.\n");
exit(1);