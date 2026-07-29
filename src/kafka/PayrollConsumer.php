<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/PayrollController.php';

class PayrollConsumer {
    private $db;
    private $payrollController;
    private $brokers;
    private $topic;
    private $groupId;

    public function __construct($brokers = 'localhost:9092', $groupId = 'payroll-consumer-group') {
        $database = new Database();
        $this->db = $database->connect();
        $this->payrollController = new PayrollController();
        $this->brokers = $brokers;
        $this->topic = 'payroll_events';
        $this->groupId = $groupId;
    }

    public function startConsuming() {
        if (extension_loaded('rdkafka')) {
            $conf = new RdKafka\Conf();
            $conf->set('metadata.broker.list', $this->brokers);
            $conf->set('group.id', $this->groupId);
            $conf->set('auto.offset.reset', 'earliest');

            $consumer = new RdKafka\Consumer($conf);
            $topic = $consumer->newTopic($this->topic);
            $topic->consumeStart(0, RD_KAFKA_OFFSET_BEGINNING);

            while (true) {
                $message = $topic->consume(0, 5000);
                if ($message->err === RD_KAFKA_RESP_ERR_NO_ERROR) {
                    $this->processMessage($message->payload);
                }
            }
        } else {
            $this->consumeFromFile();
        }
    }

    public function processMessage($payload) {
        $message = json_decode($payload, true);

        if (!$message) {
            return false;
        }

        if ($message['event_type'] === 'EMPLOYEE_CREATED') {
            return $this->handleEmployeeCreated($message);
        } elseif ($message['event_type'] === 'PAYROLL_PROCESS') {
            return $this->handlePayrollProcess($message);
        } elseif ($message['event_type'] === 'SALARY_STRUCTURE_UPDATED') {
            return $this->handleSalaryStructureUpdated($message);
        }

        return false;
    }

    private function handleEmployeeCreated($message) {
        // Log or handle employee creation event
        $this->logEvent('EMPLOYEE_CREATED', $message);
        return true;
    }

    private function handlePayrollProcess($message) {
        // Process payroll for multiple employees
        $query = "SELECT id FROM employees LIMIT ?";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$message['employee_count']]);
        $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($employees as $employee) {
            $calculation = $this->payrollController->calculatePayroll(
                $employee['id'],
                $message['month'],
                $message['year']
            );

            if ($calculation['success']) {
                $this->payrollController->processPayroll(
                    $employee['id'],
                    $message['month'],
                    $message['year'],
                    array_merge($calculation['data'], ['processed_by' => 'Kafka Consumer'])
                );
            }
        }

        $this->logEvent('PAYROLL_PROCESSED', $message);
        return true;
    }

    private function handleSalaryStructureUpdated($message) {
        // Log or handle salary structure updates
        $this->logEvent('SALARY_STRUCTURE_UPDATED', $message);
        return true;
    }

    private function consumeFromFile() {
        $logFile = __DIR__ . '/../../logs/kafka_events.log';
        if (file_exists($logFile)) {
            $lines = file($logFile, FILE_IGNORE_NEW_LINES);
            foreach ($lines as $line) {
                if (!empty($line)) {
                    $this->processMessage($line);
                }
            }
        }
    }

    private function logEvent($event_type, $message) {
        $logFile = __DIR__ . '/../../logs/consumer_events.log';
        if (!is_dir(dirname($logFile))) {
            mkdir(dirname($logFile), 0755, true);
        }
        $entry = date('Y-m-d H:i:s') . " - $event_type: " . json_encode($message) . "\n";
        file_put_contents($logFile, $entry, FILE_APPEND);
    }
}

// For command line execution
if (php_sapi_name() === 'cli') {
    $consumer = new PayrollConsumer();
    $consumer->startConsuming();
}

?>
