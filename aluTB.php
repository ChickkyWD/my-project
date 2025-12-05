<?php
    include "connect.php";

    try{
        // สร้างตาราง Part 1
        $aql1 = "CREATE TABLE IF NOT EXISTS AlupersonalInfo (
        AluID INT(6) AUTO_INCREMENT PRIMARY KEY,
        gender VARCHAR(100) NOT NULL,
        age_range VARCHAR(100) NOT NULL,
        employment_status VARCHAR(100) NULL,
        job_type VARCHAR(100) NULL,
        job_type_other TEXT NULL,
        submitdt TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL
    )ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_general_ci";

        $pdo->exec($aql1);
        echo "สร้างตาราง AlupersonalInfo สำเร็จ!<br>";

        // สร้างตาราง Part 2
        $aql2 = "CREATE TABLE IF NOT EXISTS parttwo_alu (
        aluAns2ID INT(6) AUTO_INCREMENT PRIMARY KEY,
        AluID INT(6) NOT NULL,
        curriculum1 INT(2) NOT NULL,
        curriculum2 INT(2) NOT NULL,
        curriculum3 INT(2) NOT NULL,
        curriculum4 INT(2) NOT NULL,
        curriculum5 INT(2) NOT NULL,
        curriculum6 INT(2) NOT NULL,
        curriculum7 INT(2) NOT NULL,
        teacher1 INT(2) NOT NULL,
        teacher2 INT(2) NOT NULL,
        teacher3 INT(2) NOT NULL,
        teacher4 INT(2) NOT NULL,
        env1 INT(2) NOT NULL,
        env2 INT(2) NOT NULL,
        env3 INT(2) NOT NULL,
        submitdt TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
        FOREIGN KEY (AluID) REFERENCES AlupersonalInfo(AluID)

    )ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_general_ci";

        $pdo->exec($aql2);
        echo "สร้างตาราง parttwo_alu สำเร็จ!<br>";

        // สร้างตาราง Part 3
        $aql3 = "CREATE TABLE IF NOT EXISTS partthree_alu (
        aluAns3ID INT(6) AUTO_INCREMENT PRIMARY KEY,
        AluID INT(6) NOT NULL,
        skill1 INT NULL,
        skill2 INT NULL,
        skill3 INT NULL,
        skill4 INT NULL,
        skill5 INT NULL,
        skill6 TEXT NULL,
        knowledge1 INT NULL,
        knowledge2 INT NULL,
        knowledge3 INT NULL,
        knowledge4 INT NULL,
        knowledge5 INT NULL,
        knowledge6 INT NULL,
        knowledge7 INT NULL,
        knowledge8 INT NULL,
        knowledge9 INT NULL,
        knowledge10 INT NULL,
        knowledge11 INT NULL,
        knowledge12 INT NULL,
        knowledge13 INT NULL,
        knowledge14 TEXT NULL,
        submitdt TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
        FOREIGN KEY (AluID) REFERENCES AlupersonalInfo(AluID)
    )ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_general_ci";
        $pdo->exec($aql3);
        echo "สร้างตาราง partthree_alu สำเร็จ!<br>";

        // สร้างตาราง Part 4
        $aql4 = "CREATE TABLE IF NOT EXISTS alu_suggestion (
        alu_sugID INT(6) AUTO_INCREMENT PRIMARY KEY,
        AluID INT(6) NOT NULL,
        suggestion TEXT NOT NULL,
        submitdt TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
        FOREIGN KEY (AluID) REFERENCES AlupersonalInfo(AluID)
    )ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_general_ci";
        
        $pdo->exec($aql4);
        echo "สร้างตาราง alu_suggestion สำเร็จ!<br>";


    } catch (PDOException $e) {
        die("Error creating table: " . $e->getMessage());
    }
?>