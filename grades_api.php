<?php
require_once 'api_base.php';
require_once 'cache_manager.php';

class GradesAPI extends APIBase {
    protected function handle() {
        $action = $this->getAction();

        switch ($action) {
            case 'save_grade':
                $this->saveGrade();
                break;
            case 'get_students':
                $this->getTeacherStudents();
                break;
            case 'get_student_grades':
                $this->getStudentGrades();
                break;
            case 'get_my_grades':
                $this->getMyGrades();
                break;
            case 'delete_grade':
                $this->deleteGrade();
                break;
            case 'get_students_grades':
                $this->getStudentsGrades();
                break;
            default:
                $this->error('Invalid action', 400);
        }
    }

    /**
     * Save or update grade
     */
    private function saveGrade() {
        $teacher_id = $this->getRequestData('teacher_id');
        $student_id = $this->getRequestData('student_id');
        $subject = $this->getRequestData('subject');
        $grade = $this->getRequestData('grade');
        $notes = $this->getRequestData('notes');

        $this->validateRequired(['teacher_id', 'student_id', 'subject']);

        try {
            // Use UPSERT pattern to avoid extra SELECT
            $stmt = $this->conn->prepare("
                INSERT INTO grades_notes (teacher_id, student_id, subject, grade, notes) 
                VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                    grade = VALUES(grade), 
                    notes = VALUES(notes),
                    updated_at = NOW()
            ");

            $grade_value = ($grade === '' || $grade === null) ? null : floatval($grade);
            $stmt->execute([$teacher_id, $student_id, $subject, $grade_value, $notes]);

            // Invalidate cache
            cache()->invalidateGrades($student_id, $teacher_id);

            $this->success(['rows_affected' => $stmt->rowCount()], 'Grade saved successfully');
        } catch (PDOException $e) {
            $this->error('Database error: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get students authorized for teacher
     */
    private function getTeacherStudents() {
        $teacher_id = $this->getRequestData('teacher_id');
        if (!$teacher_id) {
            $this->error('Teacher ID required', 400);
        }

        // Use cache to avoid repeated queries
        $cache_key = "teacher_students_{$teacher_id}";
        $result = cache()->get($cache_key, function() use ($teacher_id) {
            // Single optimized query instead of 3
            return $this->queryOne("
                SELECT 
                    t.teacher_id,
                    t.name,
                    t.subject,
                    t.advisor_section,
                    GROUP_CONCAT(DISTINCT sst.section) as subject_sections
                FROM teachers t
                LEFT JOIN section_subject_teachers sst ON t.teacher_id = sst.teacher_id
                WHERE t.teacher_id = ?
                GROUP BY t.teacher_id
            ", [$teacher_id]);
        }, 1800);

        if (!$result) {
            $this->error('Teacher not found', 404);
        }

        // Build allowed sections
        $allowed_sections = [];
        if ($result['advisor_section']) {
            $allowed_sections[] = $result['advisor_section'];
        }
        if ($result['subject_sections']) {
            $sections = explode(',', $result['subject_sections']);
            $allowed_sections = array_merge($allowed_sections, $sections);
        }

        if (empty($allowed_sections)) {
            $this->success(['students' => [], 'subject' => $result['subject']], 'OK');
        }

        // Fetch students with single query
        $placeholders = implode(',', array_fill(0, count($allowed_sections), '?'));
        $students = $this->queryAll("
            SELECT student_id, name, course, section 
            FROM student 
            WHERE section IN ($placeholders)
            ORDER BY name
        ", $allowed_sections);

        $this->success([
            'students' => $students,
            'subject' => $result['subject'],
            'is_advisor' => !empty($result['advisor_section']),
            'is_subject_teacher' => !empty($result['subject_sections'])
        ]);
    }

    /**
     * Get grades for student from teacher perspective
     */
    private function getStudentGrades() {
        $teacher_id = $this->getRequestData('teacher_id');
        $student_id = $this->getRequestData('student_id');

        if (!$teacher_id || !$student_id) {
            $this->error('Teacher ID and Student ID required', 400);
        }

        $cache_key = "grades_{$student_id}_{$teacher_id}";
        $grades = cache()->get($cache_key, function() use ($teacher_id, $student_id) {
            return $this->queryAll("
                SELECT subject, grade, notes, updated_at
                FROM grades_notes
                WHERE teacher_id = ? AND student_id = ?
                ORDER BY subject
            ", [$teacher_id, $student_id]);
        }, 900);

        $this->success($grades);
    }

    /**
     * Get grades for current student
     */
    private function getMyGrades() {
        $student_id = $this->requireAuth('student');

        $cache_key = "my_grades_{$student_id}";
        $result = cache()->get($cache_key, function() use ($student_id) {
            // Get student section
            $student = $this->queryOne(
                "SELECT section FROM student WHERE student_id = ?",
                [$student_id]
            );

            if (!$student) {
                return [];
            }

            // Single optimized query with proper subject resolution
            return $this->queryAll("
                SELECT 
                    gn.teacher_id,
                    t.name as teacher_name,
                    COALESCE(sst.subject, t.subject, gn.subject) as subject,
                    gn.grade,
                    gn.updated_at
                FROM grades_notes gn
                LEFT JOIN teachers t ON gn.teacher_id = t.teacher_id
                LEFT JOIN section_subject_teachers sst 
                    ON t.teacher_id = sst.teacher_id 
                    AND sst.section = ?
                WHERE gn.student_id = ?
                ORDER BY COALESCE(sst.subject, t.subject, gn.subject)
            ", [$student['section'], $student_id]);
        }, 600);

        $this->success($grades);
    }

    /**
     * Delete grade entry
     */
    private function deleteGrade() {
        $teacher_id = $this->getRequestData('teacher_id');
        $student_id = $this->getRequestData('student_id');
        $subject = $this->getRequestData('subject');

        $this->validateRequired(['teacher_id', 'student_id', 'subject']);

        $rows = $this->execute(
            "DELETE FROM grades_notes WHERE teacher_id = ? AND student_id = ? AND subject = ?",
            [$teacher_id, $student_id, $subject]
        );

        cache()->invalidateGrades($student_id, $teacher_id);
        $this->success(['rows_deleted' => $rows], 'Grade deleted');
    }

    /**
     * Get all students with their grades
     */
    private function getStudentsGrades() {
        $teacher_id = $this->getRequestData('teacher_id');
        if (!$teacher_id) {
            $this->error('Teacher ID required', 400);
        }

        $students = $this->queryAll("
            SELECT DISTINCT s.student_id, s.name, s.course
            FROM student s
            LEFT JOIN grades_notes gn ON s.student_id = gn.student_id AND gn.teacher_id = ?
            ORDER BY s.name
        ", [$teacher_id]);

        $this->success($students);
    }
}

$api = new GradesAPI();
$api->handleRequest();
?>
