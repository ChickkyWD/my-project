<?php
include 'connect.php';

try {
    // สร้างตาราง Part 1
    $sql1 = "CREATE TABLE IF NOT EXISTS StupersonalInfo (
        StuID INT(6) AUTO_INCREMENT PRIMARY KEY,
        gender VARCHAR(100) NOT NULL,
        education VARCHAR(100) NOT NULL,
        school TEXT NULL,
        province TEXT NULL,
        submitdt TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL
    )ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_general_ci";

    $pdo->exec($sql1);
    echo "สร้างตาราง StupersonalInfo สำเร็จ!<br>";

    // สร้างตาราง Part 2
    $sql2 = "CREATE TABLE IF NOT EXISTS parttwo_stu (
        answer_id INT(5) AUTO_INCREMENT PRIMARY KEY,
        StuID INT(6) NOT NULL,
        FOREIGN KEY (StuID) REFERENCES StupersonalInfo(StuID),
        reputation INT NOT NULL,
        locationU INT NOT NULL,
        promotion INT NOT NULL,
        modern INT NOT NULL,
        teaching_quality INT NOT NULL,
        employment_rate INT NOT NULL,
        cost INT NOT NULL,
        quota INT NOT NULL,
        idol INT NOT NULL,
        advice INT NOT NULL,
        job_market INT NOT NULL,
        extra_activities INT NOT NULL,
        ethics INT NOT NULL,
        teacher_experience INT NOT NULL,
        teaching_tools INT NOT NULL,
        hands_on INT NOT NULL,
        facility INT NOT NULL,
        environment INT NOT NULL,
        computers INT NOT NULL,
        internet INT NOT NULL,
        lab_equipment INT NOT NULL,
        programming INT NOT NULL,
        ai INT NOT NULL,
        data_science INT NOT NULL,
        network INT NOT NULL,
        iot INT NOT NULL,
        problem_solving INT NOT NULL,
        teamwork INT NOT NULL,
        communication INT NOT NULL,
        higher_study INT NOT NULL,
        government INT NOT NULL,
        private_sector INT NOT NULL,
        submitdt TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL
    )ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_general_ci";

    $pdo->exec($sql2);
    echo "สร้างตาราง parttwo_stu สำเร็จ!<br>";

    // สร้างตาราง Part 3
    $sql3 = "CREATE TABLE IF NOT EXISTS stu_suggestion (
        stusugID INT(5) AUTO_INCREMENT PRIMARY KEY,
        StuID INT(6) NOT NULL,
        stu_suggestion VARCHAR(255) NOT NULL,
        submitdt TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
        FOREIGN KEY (StuID) REFERENCES StupersonalInfo(StuID)
    )ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_general_ci";

    $pdo->exec($sql3);
    echo "สร้างตาราง stu_suggestion สำเร็จ!<br>";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "<br>";
}
?>