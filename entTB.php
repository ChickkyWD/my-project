<?php
include 'connect.php';

try {

    $sql1 = "CREATE TABLE IF NOT EXISTS EntpersonalInfo (
        EntID INT(6) AUTO_INCREMENT PRIMARY KEY,
        entGender VARCHAR(100) NOT NULL,
        entAgeGroup VARCHAR(100) NOT NULL,
        entEdu VARCHAR(100) NOT NULL,
        entWorkType VARCHAR(100) NULL,
        entWorkStatus_Other TEXT NULL,
        entWposition TEXT NULL,
        createAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_general_ci";
    $pdo->exec($sql1);
    echo "สร้างตาราง EntpersonalInfo สำเร็จ!<br>";

    // สร้างตาราง Part 2
    $sql2 = "CREATE TABLE IF NOT EXISTS parttwo_ent (
        entAns2ID INT(6) AUTO_INCREMENT PRIMARY KEY,
        EntID INT(6) NOT NULL,

        P2_11 VARCHAR(100) NULL,
        P2_12 VARCHAR(100) NULL,
        P2_13 VARCHAR(100) NULL,     
        P2_14 VARCHAR(100) NULL,
        P2_15 VARCHAR(100) NULL,
        P2_16 VARCHAR(100) NULL,
        P2_17 VARCHAR(100) NULL,
        P2_18 VARCHAR(100) NULL,
        P2_19 VARCHAR(100) NULL,
        P2_110 VARCHAR(100) NULL,
        P2_111 VARCHAR(100) NULL,
        P2_112 VARCHAR(100) NULL,
        P2_113 VARCHAR(100) NULL,
        P2_114 TEXT NULL,

        P2_21 VARCHAR(100) NULL,
        P2_22 VARCHAR(100) NULL,
        P2_23 VARCHAR(100) NULL,
        P2_24 VARCHAR(100) NULL,
        P2_25 VARCHAR(100) NULL,
        P2_26 VARCHAR(100) NULL,
        P2_27 VARCHAR(100) NULL,
        P2_28 VARCHAR(100) NULL,
        P2_29 VARCHAR(100) NULL,
        P2_210 VARCHAR(100) NULL,
        P2_211 VARCHAR(100) NULL,
        P2_212 VARCHAR(100) NULL,
        P2_213 VARCHAR(100) NULL,
        P2_214 TEXT NULL,
        
        
        submitdt TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
        FOREIGN KEY (EntID) REFERENCES EntpersonalInfo(EntID)
            
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_general_ci";
    $pdo->exec($sql2);
    echo "สร้างตาราง parttwo_ent สำเร็จ!<br>";

    // สร้างตาราง Part 3
    $sql3 = "CREATE TABLE IF NOT EXISTS partthree_ent (
        entAns3ID INT(6) AUTO_INCREMENT PRIMARY KEY,
        EntID INT(6) NOT NULL,

        P3_11 INT(2) NOT NULL,
        P3_12 INT(2) NOT NULL,
        P3_13 INT(2) NOT NULL,
        P3_14 INT(2) NOT NULL,

        P3_21 INT(2) NOT NULL,
        P3_22 INT(2) NOT NULL,

        submitdt TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
        FOREIGN KEY (EntID) REFERENCES EntpersonalInfo(EntID)

    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_general_ci";
    $pdo->exec($sql3);
    echo "สร้างตาราง partthree_ent สำเร็จ!<br>";

    // สร้างตาราง Part 4
    $sql4 = "CREATE TABLE IF NOT EXISTS partfour_ent (
        entAns4ID INT(6) AUTO_INCREMENT PRIMARY KEY,
        EntID INT(6) NOT NULL,

        P4_11 VARCHAR(100) NULL,
        P4_12 VARCHAR(100) NULL,
        P4_13 VARCHAR(100) NULL,
        P4_14 VARCHAR(100) NULL,
        P4_15 VARCHAR(100) NULL,
        P4_16 VARCHAR(100) NULL,
        P4_17 VARCHAR(100) NULL,
        P4_18 VARCHAR(100) NULL,
        P4_19 VARCHAR(100) NULL,
        P4_110 TEXT NULL,

        P4_21 VARCHAR(100) NULL,
        P4_22 VARCHAR(100) NULL,
        P4_23 VARCHAR(100) NULL,
        P4_24 VARCHAR(100) NULL,
        P4_25 VARCHAR(100) NULL,
        P4_26 VARCHAR(100) NULL,
        P4_27 VARCHAR(100) NULL,
        P4_28 VARCHAR(100) NULL,
        P4_29 VARCHAR(100) NULL,
        P4_210 VARCHAR(100) NULL,
        P4_211 VARCHAR(100) NULL,
        P4_212 VARCHAR(100) NULL,
        P4_213 VARCHAR(100) NULL,
        P4_214 TEXT NULL,

        submitdt TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
        FOREIGN KEY (EntID) REFERENCES EntpersonalInfo(EntID)

    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_general_ci";
    $pdo->exec($sql4);
    echo "สร้างตาราง partfour_ent สำเร็จ!<br>";

    // สร้างตารางเก็บข้อเสนอแนะ
    $sql5 = "CREATE TABLE IF NOT EXISTS ent_suggestions (
        entsugID INT(5) AUTO_INCREMENT PRIMARY KEY,
        EntID INT(6) NOT NULL,
        ent_suggestion TEXT NULL,
        submitdt TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
        FOREIGN KEY (EntID) REFERENCES EntpersonalInfo(EntID)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_general_ci";
    $pdo->exec($sql5);
    echo "สร้างตาราง ent_suggestions สำเร็จ!<br>";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "<br>";

}
?>