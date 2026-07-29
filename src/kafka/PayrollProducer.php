<?php

require_once __DIR__ . '/../config/database.php';

class PayrollProducer {
    private $db;
    private $brokers;
    private $topic;

    public function __construct($brokers = 'localhost:9092') {
        $database = new Database();
        $this->db = $database->connect();
        $this->brokers = $brokers;
        $this->topic = 'payroll_events';
    }

    public function publishEmployeeEvent($event_type, $employee_id, $data) {
        $message = [
            'event_type' => $event_type,
            'employee_id' => $employee_id,
            'timestamp' => date('Y-m-d H:i:s'),
            'data' => $data
        ];

        // Send to Kafka using librdkafka
        if (extension_loaded('rdkafka')) {
            $conf = new RdKafka\Conf();
            $conf->set('metadata.broker.list', $this->brokers);
            $producer = new RdKafka\Producer($conf);
            $topic = $producer->newTopic($this->topic);
            $topic->produce(RD_KAFKA_PARTITION_UA, 0, json_encode($message));
            $producer->flush(10000);
        } else {
            // Fallback: Log to file if Kafka extension not available
            $this->logMessage($message);
        }

        return true;
    }

    public function publishPayrollProcessEvent($month, $year, $employee_count) {
        $message = [
            'event_type' => 'PAYROLL_PROCESS',
            'month' => $month,
            'year' => $year,
            'employee_count' => $employee_count,
            'timestamp' => date('Y-m-d H:i:s'),
            'status' => 'INITIATED'
        ];

        if (extension_loaded('rdkafka')) {
            $conf = new RdKafka\Conf();
            $conf->set('metadata.broker.list', $this->brokers);
            $producer = new RdKafka\Producer($conf);
            $topic = $producer->newTopic($this->topic);
            $topic->produce(RD_KAFKA_PARTITION_UA, 0, json_encode($message));
            $producer->flush(10000);
        } else {
            $this->logMessage($message);
        }

        return true;
    }

    private function logMessage($message) {
        $logFile = __DIR__ . '/../../logs/kafka_events.log';
        if (!is_dir(dirname($logFile))) {
            mkdir(dirname($logFile), 0755, true);
        }
        file_put_contents($logFile, json_encode($message) . "\n", FILE_APPEND);
    }
}

?>
