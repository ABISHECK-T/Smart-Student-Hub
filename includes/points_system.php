<?php
/**
 * Points Calculation System for Student Activities
 * Calculates points based on event level and achievement level
 */

/**
 * Calculate points for an activity based on levels
 * @param string $event_level Event level (Local, State, National, International)
 * @param string $achievement_level Achievement level (Participant, Runner-up, Winner)
 * @param string $activity_type Activity type (Technical, Cultural, Sports, etc.)
 * @return int Total points for the activity
 */
function calculate_activity_points($event_level, $achievement_level, $activity_type = '') {
    $points = 0;
    
    // Base points for event level
    $event_points = [
        'Local' => 10,
        'State' => 20,
        'National' => 50,
        'International' => 100
    ];
    
    // Additional points for achievement level
    $achievement_points = [
        'Participant' => 0,
        'Runner-up' => 15,
        'Winner' => 30
    ];
    
    // Activity type multipliers
    $type_multipliers = [
        'Technical' => 1.2,
        'Research' => 1.3,
        'Innovation' => 1.3,
        'Cultural' => 1.0,
        'Sports' => 1.1,
        'Social Service' => 1.1,
        'Leadership' => 1.2
    ];
    
    // Calculate base points
    $points += $event_points[$event_level] ?? 0;
    $points += $achievement_points[$achievement_level] ?? 0;
    
    // Apply activity type multiplier
    $multiplier = $type_multipliers[$activity_type] ?? 1.0;
    $points = (int)($points * $multiplier);
    
    return $points;
}

/**
 * Get total points for a student (including academic marks)
 * @param mysqli $mysqli Database connection
 * @param int $student_id Student ID
 * @return int Total points
 */
function get_student_total_points($mysqli, $student_id) {
    // Get activity points
    $stmt = $mysqli->prepare('
        SELECT event_level, achievement_level, activity_type 
        FROM activities 
        WHERE student_id = ? AND status = "approved"
    ');
    $stmt->bind_param('i', $student_id);
    $stmt->execute();
    $activities = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    $activity_points = 0;
    foreach ($activities as $activity) {
        $activity_points += calculate_activity_points(
            $activity['event_level'],
            $activity['achievement_level'],
            $activity['activity_type']
        );
    }
    
    // Get academic points from marks
    $academic_points = get_student_academic_points($mysqli, $student_id);
    
    return $activity_points + $academic_points;
}

/**
 * Calculate academic points based on student marks
 * @param mysqli $mysqli Database connection
 * @param int $student_id Student ID
 * @return int Academic points
 */
function get_student_academic_points($mysqli, $student_id) {
    $stmt = $mysqli->prepare('
        SELECT AVG((marks/max_marks)*100) as avg_percentage
        FROM student_marks 
        WHERE student_id = ?
        GROUP BY student_id
    ');
    $stmt->bind_param('i', $student_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if (!$result || $result['avg_percentage'] === null) {
        return 0;
    }
    
    $avg_percentage = $result['avg_percentage'];
    
    // Points based on academic performance
    if ($avg_percentage >= 90) {
        return 50; // Excellent performance
    } elseif ($avg_percentage >= 80) {
        return 40; // Very good performance
    } elseif ($avg_percentage >= 70) {
        return 30; // Good performance
    } elseif ($avg_percentage >= 60) {
        return 20; // Average performance
    } elseif ($avg_percentage >= 50) {
        return 10; // Below average performance
    } else {
        return 0; // Poor performance
    }
}

/**
 * Get points breakdown for a student
 * @param mysqli $mysqli Database connection  
 * @param int $student_id Student ID
 * @return array Points breakdown by activity
 */
function get_student_points_breakdown($mysqli, $student_id) {
    $stmt = $mysqli->prepare('
        SELECT id, title, event_level, achievement_level, activity_type, created_at
        FROM activities 
        WHERE student_id = ? AND status = "approved"
        ORDER BY created_at DESC
    ');
    $stmt->bind_param('i', $student_id);
    $stmt->execute();
    $activities = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    $breakdown = [];
    foreach ($activities as $activity) {
        $points = calculate_activity_points(
            $activity['event_level'],
            $activity['achievement_level'],
            $activity['activity_type']
        );
        
        $breakdown[] = [
            'id' => $activity['id'],
            'title' => $activity['title'],
            'event_level' => $activity['event_level'],
            'achievement_level' => $activity['achievement_level'],
            'activity_type' => $activity['activity_type'],
            'points' => $points,
            'date' => $activity['created_at']
        ];
    }
    
    return $breakdown;
}

/**
 * Get student ranking in their department
 * @param mysqli $mysqli Database connection
 * @param int $student_id Student ID
 * @return array Ranking information
 */
function get_student_ranking($mysqli, $student_id) {
    // Get student's department
    $stmt = $mysqli->prepare('SELECT department FROM users WHERE id = ?');
    $stmt->bind_param('i', $student_id);
    $stmt->execute();
    $student = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if (!$student) {
        return ['rank' => 0, 'total_students' => 0, 'department' => ''];
    }
    
    // Get all students in the same department with their points
    $stmt = $mysqli->prepare('
        SELECT u.id, u.name,
               COALESCE(SUM(
                   CASE 
                       WHEN a.event_level = "International" THEN 100
                       WHEN a.event_level = "National" THEN 50  
                       WHEN a.event_level = "State" THEN 20
                       WHEN a.event_level = "Local" THEN 10
                       ELSE 0
                   END +
                   CASE
                       WHEN a.achievement_level = "Winner" THEN 30
                       WHEN a.achievement_level = "Runner-up" THEN 15
                       ELSE 0
                   END
               ), 0) as total_points
        FROM users u 
        LEFT JOIN activities a ON u.id = a.student_id AND a.status = "approved"
        WHERE u.role = "student" AND u.department = ?
        GROUP BY u.id, u.name
        ORDER BY total_points DESC, u.name ASC
    ');
    $stmt->bind_param('s', $student['department']);
    $stmt->execute();
    $rankings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    $rank = 0;
    $total_students = count($rankings);
    
    foreach ($rankings as $index => $student_rank) {
        if ($student_rank['id'] == $student_id) {
            $rank = $index + 1;
            break;
        }
    }
    
    return [
        'rank' => $rank,
        'total_students' => $total_students,
        'department' => $student['department'],
        'rankings' => $rankings
    ];
}

/**
 * Get points leaderboard for a department
 * @param mysqli $mysqli Database connection
 * @param string $department Department name
 * @param int $limit Number of top students to return
 * @return array Top students with points
 */
function get_department_leaderboard($mysqli, $department, $limit = 10) {
    $stmt = $mysqli->prepare('
        SELECT u.id, u.name, u.email,
               COUNT(a.id) as total_activities,
               COALESCE(SUM(
                   CASE 
                       WHEN a.event_level = "International" THEN 100
                       WHEN a.event_level = "National" THEN 50  
                       WHEN a.event_level = "State" THEN 20
                       WHEN a.event_level = "Local" THEN 10
                       ELSE 0
                   END +
                   CASE
                       WHEN a.achievement_level = "Winner" THEN 30
                       WHEN a.achievement_level = "Runner-up" THEN 15
                       ELSE 0
                   END
               ), 0) as total_points
        FROM users u 
        LEFT JOIN activities a ON u.id = a.student_id AND a.status = "approved"
        WHERE u.role = "student" AND u.department = ?
        GROUP BY u.id, u.name, u.email
        HAVING total_points > 0
        ORDER BY total_points DESC, total_activities DESC, u.name ASC
        LIMIT ?
    ');
    $stmt->bind_param('si', $department, $limit);
    $stmt->execute();
    $leaderboard = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    return $leaderboard;
}
?>