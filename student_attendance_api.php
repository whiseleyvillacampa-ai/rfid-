<?php
require_once 'api_base.php';
require_once 'cache_manager.php';

class StudentAttendanceAPI extends APIBase {
    protected function handle() {
        $student_id = $this->requireAuth('student');
        $page = $this->getParam('page', 'int', 1);

        // Use cached query with pagination
        $cache_key = "attendance_{$student_id}_page{$page}";
        $results = cache()->get($cache_key, function() use ($student_id, $page) {
            return $this->paginate(
                "SELECT 
                    DATE_FORMAT(date, '%Y-%m-%d') as date,
                    DATE_FORMAT(time_in, '%H:%i:%s') as time_in,
                    status
                FROM attendance
                WHERE student_id = ?
                ORDER BY date DESC, time_in DESC",
                [$student_id],
                $page,
                30
            );
        }, 300);

        $this->setNoCacheHeader();
        $this->success($results);
    }
}

$api = new StudentAttendanceAPI();
$api->handleRequest();
