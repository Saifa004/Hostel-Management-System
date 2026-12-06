-- MySQL dump 10.13  Distrib 8.0.46, for macos15 (arm64)
--
-- Host: 127.0.0.1    Database: hostel_management_system
-- ------------------------------------------------------
-- Server version	5.5.5-10.11.19-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `admin`
--

DROP TABLE IF EXISTS `admin`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `admin` (
  `Admin_ID` varchar(30) NOT NULL,
  `Admin_Name` varchar(100) NOT NULL,
  `Admin_Email` varchar(100) DEFAULT NULL,
  `Password_Hash` varchar(255) NOT NULL,
  PRIMARY KEY (`Admin_ID`),
  UNIQUE KEY `Admin_Email` (`Admin_Email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admin`
--

LOCK TABLES `admin` WRITE;
/*!40000 ALTER TABLE `admin` DISABLE KEYS */;
INSERT INTO `admin` VALUES ('A001','Hostel Admin','admin@hostel.com','$2y$10$mthzmxtqEiOMRZVVAa1g9usnaG/eVoNaFLYBhoQNePEEnwRwgbpkG');
/*!40000 ALTER TABLE `admin` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `allocation`
--

DROP TABLE IF EXISTS `allocation`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `allocation` (
  `Allocation_ID` int(11) NOT NULL AUTO_INCREMENT,
  `Student_ID` varchar(30) NOT NULL,
  `Room_ID` varchar(20) NOT NULL,
  `Allocation_Date` date NOT NULL,
  `Allocation_Status` varchar(20) DEFAULT 'Active',
  `Change_Reason` text DEFAULT NULL,
  PRIMARY KEY (`Allocation_ID`),
  KEY `Student_ID` (`Student_ID`),
  KEY `Room_ID` (`Room_ID`),
  CONSTRAINT `allocation_ibfk_1` FOREIGN KEY (`Student_ID`) REFERENCES `student` (`Student_ID`),
  CONSTRAINT `allocation_ibfk_2` FOREIGN KEY (`Room_ID`) REFERENCES `room` (`Room_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `allocation`
--

LOCK TABLES `allocation` WRITE;
/*!40000 ALTER TABLE `allocation` DISABLE KEYS */;
INSERT INTO `allocation` VALUES (2,'E101','R202','2026-11-27','Changed',NULL),(3,'E102','R101','2026-11-27','Changed',NULL),(4,'E102','R202','2026-11-27','Active',NULL),(5,'E103','R202','2026-11-27','Active',NULL),(6,'E104','R101','2026-11-27','Inactive',NULL),(7,'E106','R101','2026-11-28','Inactive',NULL),(8,'E105','R201','2026-11-28','Active',NULL),(9,'E101','R101','2026-12-01','Inactive',NULL),(10,'E108','R101','2026-12-01','Active',NULL),(11,'E109','R102','2026-12-01','Active',NULL),(12,'E101','R202','2026-12-03','Active',NULL),(13,'E104','R102','2026-12-03','Active',NULL),(14,'E106','R301','2026-12-03','Active',NULL),(15,'E110','R102','2026-12-03','Active',NULL),(16,'E107','R102','2026-12-03','Changed',NULL),(17,'E107','R101','2026-12-03','Active',NULL),(18,'E111','R101','2026-12-05','Active',NULL);
/*!40000 ALTER TABLE `allocation` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `application`
--

DROP TABLE IF EXISTS `application`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `application` (
  `Application_ID` int(11) NOT NULL AUTO_INCREMENT,
  `Student_ID` varchar(30) NOT NULL,
  `Application_Date` date NOT NULL,
  `Application_Type` varchar(50) NOT NULL,
  `Application_Reason` varchar(255) DEFAULT NULL,
  `Application_Status` varchar(20) DEFAULT 'Pending',
  `Admin_Remarks` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`Application_ID`),
  KEY `Student_ID` (`Student_ID`),
  CONSTRAINT `application_ibfk_1` FOREIGN KEY (`Student_ID`) REFERENCES `student` (`Student_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `application`
--

LOCK TABLES `application` WRITE;
/*!40000 ALTER TABLE `application` DISABLE KEYS */;
INSERT INTO `application` VALUES (1,'E101','2026-11-26','Accommodation',NULL,'Approved','Room 202 assigned '),(4,'E102','2026-11-27','Accommodation','','Approved','Assigned'),(5,'E102','2026-11-27','Room Change Request','personal problem','Approved','Assigned'),(6,'E103','2026-11-27','Accommodation','','Approved','Assigned'),(7,'E104','2026-11-27','Accommodation','','Rejected','not available currently'),(8,'E104','2026-11-27','Accommodation','','Approved','Allocated'),(9,'E106','2026-11-28','Accommodation','','Approved','Assigned'),(10,'E105','2026-11-28','Accommodation','','Approved','Assigned'),(11,'E101','2026-12-01','Room Change Request','Noisy Environment','Approved','Given'),(12,'E108','2026-12-01','Accommodation','','Approved','Given'),(13,'E109','2026-12-01','Accommodation','','Approved','given'),(14,'E110','2026-12-03','Accommodation','','Approved','Given'),(15,'E107','2026-12-03','Accommodation','','Approved','Given'),(16,'E107','2026-12-03','Room Change Request','Roomate Problem','Rejected',''),(17,'E107','2026-12-03','Room Change Request','roomate','Approved','Given'),(18,'E108','2026-12-04','Room Change Request','Fights between Roomates','Pending',''),(19,'E111','2026-12-05','Accommodation','','Approved','given');
/*!40000 ALTER TABLE `application` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notice`
--

DROP TABLE IF EXISTS `notice`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notice` (
  `Notice_ID` int(11) NOT NULL AUTO_INCREMENT,
  `Notice_Title` varchar(150) NOT NULL,
  `Notice_Content` text NOT NULL,
  `Publish_Date` date NOT NULL,
  `Admin_ID` varchar(30) DEFAULT NULL,
  PRIMARY KEY (`Notice_ID`),
  KEY `Admin_ID` (`Admin_ID`),
  CONSTRAINT `notice_ibfk_1` FOREIGN KEY (`Admin_ID`) REFERENCES `admin` (`Admin_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notice`
--

LOCK TABLES `notice` WRITE;
/*!40000 ALTER TABLE `notice` DISABLE KEYS */;
INSERT INTO `notice` VALUES (1,'Payment deadline','must pay within 2nd dec,2026','2026-11-26','A001'),(2,'Semester End','Finals starts from 19th Dec','2026-11-26','A001'),(3,'Result Published.','Semester End Result Published. Please check your Results.','2026-11-27','A001'),(5,'Classes Begins from','New Semester starts from 1st January','2026-11-30','A001');
/*!40000 ALTER TABLE `notice` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notification`
--

DROP TABLE IF EXISTS `notification`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notification` (
  `Notification_ID` int(11) NOT NULL AUTO_INCREMENT,
  `Recipient_Type` enum('Student','Admin') NOT NULL,
  `Recipient_ID` varchar(30) NOT NULL,
  `Notification_Title` varchar(150) NOT NULL,
  `Notification_Message` text NOT NULL,
  `Related_Link` varchar(255) DEFAULT NULL,
  `Is_Read` tinyint(1) DEFAULT 0,
  `Created_At` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`Notification_ID`),
  KEY `idx_recipient` (`Recipient_Type`,`Recipient_ID`),
  KEY `idx_notification_status` (`Is_Read`)
) ENGINE=InnoDB AUTO_INCREMENT=61 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notification`
--

LOCK TABLES `notification` WRITE;
/*!40000 ALTER TABLE `notification` DISABLE KEYS */;
INSERT INTO `notification` VALUES (1,'Admin','A001','New Hostel Application','Student ID E104 has submitted a Accommodation application. Application ID: 8','admin-application.php',1,'2026-11-27 15:54:36'),(2,'Student','E104','Hostel Application Approved','Your accommodation application (Application ID: 8) has been approved. Your allocated room is Room 101. Admin Remarks: Allocated','student-application-status.php',1,'2026-11-27 16:23:50'),(3,'Student','E104','New Payment Record','A new Room Fee payment record of ৳3,000.00 has been added. Payment ID: 5. Status: Pending.','student-payment.php',1,'2026-11-27 16:31:58'),(4,'Student','E104','Payment Status Updated','Your Room Fee payment of ৳3,000.00 has been marked as Paid. Payment ID: 5.','student-payment.php',1,'2026-11-27 16:33:11'),(5,'Student','E102','New Hostel Notice','A new notice has been published: Result Published. Notice ID: 3','student-notices.php',0,'2026-11-27 16:40:15'),(6,'Student','E103','New Hostel Notice','A new notice has been published: Result Published. Notice ID: 3','student-notices.php',1,'2026-11-27 16:40:16'),(7,'Student','E104','New Hostel Notice','A new notice has been published: Result Published. Notice ID: 3','student-notices.php',1,'2026-11-27 16:40:16'),(8,'Student','E101','New Hostel Notice','A new notice has been published: Result Published. Notice ID: 3','student-notices.php',1,'2026-11-27 16:40:16'),(9,'Student','E105','New Hostel Notice','A new notice has been published: Result Published. Notice ID: 3','student-notices.php',1,'2026-11-27 16:40:16'),(10,'Admin','A001','New Hostel Application','Student ID E106 has submitted a Accommodation application. Application ID: 9','admin-application.php',1,'2026-11-27 18:02:42'),(11,'Student','E106','Hostel Application Approved','Your accommodation application (Application ID: 9) has been approved. Your allocated room is Room 101. Admin Remarks: Assigned','student-application-status.php',1,'2026-11-27 18:04:25'),(12,'Admin','A001','New Hostel Application','Student ID E105 has submitted a Accommodation application. Application ID: 10','admin-application.php',1,'2026-11-28 13:39:19'),(13,'Student','E105','Hostel Application Approved','Your accommodation application (Application ID: 10) has been approved. Your allocated room is Room 201. Admin Remarks: Assigned','student-application-status.php',1,'2026-11-28 13:39:54'),(14,'Admin','A001','New Hostel Application','Student ID E101 has submitted a Room Change Request application. Application ID: 11','admin-application.php',1,'2026-11-30 20:04:18'),(15,'Student','E101','Hostel Application Approved','Your room change request (Application ID: 11) has been approved. Your new allocated room is Room 101. Admin Remarks: Given','student-application-status.php',1,'2026-11-30 20:06:32'),(16,'Admin','A001','New Hostel Application','Student ID E108 has submitted a Accommodation application. Application ID: 12','admin-application.php',1,'2026-11-30 21:04:31'),(17,'Student','E108','New Payment Record','A new Room Fee payment record of ৳5,000.00 has been added. Payment ID: 6. Status: Pending.','student-payment.php',1,'2026-11-30 21:05:48'),(18,'Student','E108','Hostel Application Approved','Your accommodation application (Application ID: 12) has been approved. Your allocated room is Room 101. Admin Remarks: Given','student-application-status.php',0,'2026-11-30 21:22:08'),(19,'Student','E102','New Hostel Notice','A new notice has been published: fvdfb. Notice ID: 4','student-notices.php',0,'2026-11-30 21:36:15'),(20,'Student','E103','New Hostel Notice','A new notice has been published: fvdfb. Notice ID: 4','student-notices.php',1,'2026-11-30 21:36:15'),(21,'Student','E107','New Hostel Notice','A new notice has been published: fvdfb. Notice ID: 4','student-notices.php',1,'2026-11-30 21:36:15'),(22,'Student','E104','New Hostel Notice','A new notice has been published: fvdfb. Notice ID: 4','student-notices.php',1,'2026-11-30 21:36:15'),(23,'Student','E108','New Hostel Notice','A new notice has been published: fvdfb. Notice ID: 4','student-notices.php',0,'2026-11-30 21:36:15'),(24,'Student','E101','New Hostel Notice','A new notice has been published: fvdfb. Notice ID: 4','student-notices.php',1,'2026-11-30 21:36:15'),(25,'Student','E105','New Hostel Notice','A new notice has been published: fvdfb. Notice ID: 4','student-notices.php',0,'2026-11-30 21:36:15'),(26,'Student','E106','New Hostel Notice','A new notice has been published: fvdfb. Notice ID: 4','student-notices.php',1,'2026-11-30 21:36:15'),(27,'Student','E108','New Payment Record','A new Meal Fee payment record of ৳2,000.00 has been added. Payment ID: 7. Status: Pending.','student-payment.php',1,'2026-11-30 21:42:24'),(28,'Student','E108','New Payment Record','A new Meal Fee payment record of ৳2,000.00 has been added. Payment ID: 8. Status: Pending.','student-payment.php',1,'2026-11-30 21:42:47'),(29,'Student','E108','New Payment Record','A new Meal Fee payment record of ৳2,000.00 has been added. Payment ID: 9. Status: Pending.','student-payment.php',0,'2026-11-30 21:48:31'),(30,'Student','E108','Payment Status Updated','Your Room Fee payment of ৳5,000.00 has been marked as Paid. Payment ID: 6.','student-payment.php',0,'2026-11-30 21:49:49'),(31,'Student','E108','Payment Status Updated','Your Meal Fee payment of ৳2,000.00 has been marked as Paid. Payment ID: 9.','student-payment.php',0,'2026-11-30 21:49:54'),(32,'Student','E102','New Hostel Notice','A new notice has been published: Classes Begins from. Notice ID: 5','student-notices.php',0,'2026-11-30 21:55:31'),(33,'Student','E103','New Hostel Notice','A new notice has been published: Classes Begins from. Notice ID: 5','student-notices.php',1,'2026-11-30 21:55:31'),(34,'Student','E107','New Hostel Notice','A new notice has been published: Classes Begins from. Notice ID: 5','student-notices.php',1,'2026-11-30 21:55:31'),(35,'Student','E104','New Hostel Notice','A new notice has been published: Classes Begins from. Notice ID: 5','student-notices.php',1,'2026-11-30 21:55:31'),(36,'Student','E108','New Hostel Notice','A new notice has been published: Classes Begins from. Notice ID: 5','student-notices.php',0,'2026-11-30 21:55:31'),(37,'Student','E101','New Hostel Notice','A new notice has been published: Classes Begins from. Notice ID: 5','student-notices.php',1,'2026-11-30 21:55:31'),(38,'Student','E105','New Hostel Notice','A new notice has been published: Classes Begins from. Notice ID: 5','student-notices.php',0,'2026-11-30 21:55:31'),(39,'Student','E106','New Hostel Notice','A new notice has been published: Classes Begins from. Notice ID: 5','student-notices.php',1,'2026-11-30 21:55:31'),(40,'Admin','A001','New Hostel Application','Student ID E109 has submitted a Accommodation application. Application ID: 13','admin-application.php',1,'2026-12-01 03:37:49'),(41,'Student','E109','Hostel Application Approved','Your accommodation application (Application ID: 13) has been approved. Your allocated room is Room 102. Admin Remarks: given','student-application-status.php',0,'2026-12-01 03:38:35'),(42,'Student','E109','New Payment Record','A new Room Fee payment record of ৳3,000.00 has been added. Payment ID: 10. Status: Pending.','student-payment.php',0,'2026-12-01 03:39:20'),(43,'Student','E101','New Payment Record','A new Meal Fee payment record of ৳400.00 has been added. Payment ID: 11. Status: Pending.','student-payment.php',1,'2026-12-03 08:09:45'),(44,'Student','E101','Payment Status Updated','Your Meal Fee payment of ৳400.00 has been marked as Paid. Payment ID: 11.','student-payment.php',1,'2026-12-03 08:10:56'),(45,'Student','E109','Payment Status Updated','Your Room Fee payment of ৳3,000.00 has been marked as Paid. Payment ID: 10.','student-payment.php',0,'2026-12-03 08:10:58'),(46,'Student','E104','Room Allocation Updated','Your room allocation has been changed to Room 102 by the Admin.','student-room.php',1,'2026-12-03 08:54:46'),(47,'Student','E106','Room Allocation Updated','Your room allocation has been changed to Room 301 by the Admin.','student-room.php',1,'2026-12-03 09:00:33'),(48,'Admin','A001','New Hostel Application','Student ID E110 has submitted a Accommodation application. Application ID: 14','admin-application.php',1,'2026-12-03 09:16:52'),(49,'Student','E110','Hostel Application Approved','Your accommodation application (Application ID: 14) has been approved. Your allocated room is Room 102. Admin Remarks: Given','student-application-status.php',1,'2026-12-03 10:00:38'),(50,'Admin','A001','New Hostel Application','Student ID E107 has submitted a Accommodation application. Application ID: 15','admin-application.php',1,'2026-12-03 10:02:33'),(51,'Student','E107','Hostel Application Approved','Your accommodation application (Application ID: 15) has been approved. Your allocated room is Room 102. Admin Remarks: Given','student-application-status.php',1,'2026-12-03 10:05:06'),(52,'Admin','A001','New Hostel Application','Student ID E107 has submitted a Room Change Request application. Application ID: 16','admin-application.php',1,'2026-12-03 10:06:06'),(53,'Student','E107','Hostel Application Rejected','Your hostel application (Application ID: 16) has been rejected.','student-application-status.php',1,'2026-12-03 10:23:56'),(54,'Admin','A001','New Hostel Application','Student ID E107 has submitted a Room Change Request application. Application ID: 17','admin-application.php',1,'2026-12-03 10:24:27'),(55,'Student','E107','Hostel Application Approved','Your room change request (Application ID: 17) has been approved. Your new allocated room is Room 101. Admin Remarks: Given','student-application-status.php',1,'2026-12-03 10:51:43'),(56,'Admin','A001','New Hostel Application','Student ID E108 has submitted a Room Change Request application. Application ID: 18','admin-application.php',0,'2026-12-04 17:48:41'),(57,'Admin','A001','New Hostel Application','Student ID E111 has submitted a Accommodation application. Application ID: 19','admin-application.php',1,'2026-12-04 18:14:25'),(58,'Student','E111','Hostel Application Approved','Your accommodation application (Application ID: 19) has been approved. Your allocated room is Room 101. Admin Remarks: given','student-application-status.php',1,'2026-12-04 18:16:30'),(59,'Student','E101','New Payment Record','A new Room Fee payment record of ৳600.00 has been added. Payment ID: 12. Status: Pending.','student-payment.php',1,'2026-12-04 18:29:49'),(60,'Student','E101','Payment Status Updated','Your Room Fee payment of ৳600.00 has been marked as Paid. Payment ID: 12.','student-payment.php',0,'2026-12-04 18:32:46');
/*!40000 ALTER TABLE `notification` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payment`
--

DROP TABLE IF EXISTS `payment`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `payment` (
  `Payment_ID` int(11) NOT NULL AUTO_INCREMENT,
  `Student_ID` varchar(30) NOT NULL,
  `Payment_Type` varchar(50) DEFAULT NULL,
  `Amount` decimal(10,2) NOT NULL,
  `Payment_Date` date DEFAULT NULL,
  `Payment_Method` varchar(30) DEFAULT NULL,
  `Payment_Status` varchar(20) DEFAULT 'Pending',
  PRIMARY KEY (`Payment_ID`),
  KEY `Student_ID` (`Student_ID`),
  CONSTRAINT `payment_ibfk_1` FOREIGN KEY (`Student_ID`) REFERENCES `student` (`Student_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payment`
--

LOCK TABLES `payment` WRITE;
/*!40000 ALTER TABLE `payment` DISABLE KEYS */;
INSERT INTO `payment` VALUES (1,'E101','Room Fee',7000.00,'2026-11-20','Bank Transfer','Paid'),(2,'E101','Meal Fee',550.00,'2026-11-25','Cash','Paid'),(3,'E103','Room Fee',7000.00,'2026-12-02','Bank Transfer','Paid'),(4,'E105','Meal Fee',500.00,'2026-12-05','Cash','Paid'),(5,'E104','Room Fee',3000.00,'2026-11-30','Cash','Paid'),(6,'E108','Room Fee',5000.00,'2026-12-10','Bank Transfer','Paid'),(9,'E108','Meal Fee',2000.00,'2026-12-10','Cash','Paid'),(10,'E109','Room Fee',3000.00,'2026-12-05','Bank Transfer','Paid'),(11,'E101','Meal Fee',400.00,'2026-12-12','Bank Transfer','Paid'),(12,'E101','Room Fee',600.00,'2026-12-18','Cash','Paid');
/*!40000 ALTER TABLE `payment` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `room`
--

DROP TABLE IF EXISTS `room`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `room` (
  `Room_ID` varchar(20) NOT NULL,
  `Room_Number` varchar(10) NOT NULL,
  `Floor` varchar(10) DEFAULT NULL,
  `Room_Capacity` int(11) NOT NULL,
  `Current_Student` int(11) DEFAULT 0,
  `Available_Seats` int(11) NOT NULL,
  PRIMARY KEY (`Room_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `room`
--

LOCK TABLES `room` WRITE;
/*!40000 ALTER TABLE `room` DISABLE KEYS */;
INSERT INTO `room` VALUES ('R101','101','1st',4,3,1),('R102','102','1st',4,3,1),('R201','201','2nd',4,1,3),('R202','202','2nd',3,3,0),('R301','301','3rd',4,1,3);
/*!40000 ALTER TABLE `room` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `student`
--

DROP TABLE IF EXISTS `student`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `student` (
  `Student_ID` varchar(30) NOT NULL,
  `Student_Name` varchar(100) NOT NULL,
  `Student_Department` varchar(50) DEFAULT NULL,
  `Semester` varchar(20) DEFAULT NULL,
  `Student_Email` varchar(100) DEFAULT NULL,
  `Phone_Number` varchar(20) DEFAULT NULL,
  `Guardian_Name` varchar(100) DEFAULT NULL,
  `Guardian_Contact` varchar(20) DEFAULT NULL,
  `Password_Hash` varchar(255) NOT NULL,
  PRIMARY KEY (`Student_ID`),
  UNIQUE KEY `Student_Email` (`Student_Email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `student`
--

LOCK TABLES `student` WRITE;
/*!40000 ALTER TABLE `student` DISABLE KEYS */;
INSERT INTO `student` VALUES ('E101','Saifa Sultana','CCE','5th','saifa@gmail.com','01912345678','Shahab Uddin','01812345678','$2y$10$WMZwUgQegVVeSfOrYjq2gemQQeNVKowM7HCG8XDDqWa1azcsDJPPe'),('E102','Ayesha Rahman','CSE','1st','ayesha102@gmail.com','01711000002','Abdul Rahman','01811000002','$2y$10$E2PGSBjdAV5svClmPlksy.OdQWRzSms0nniL69hkguIb.ZBupd4x.'),('E103','Fatima Akther','EEE','2nd','Fatima94@gmail.com','0165798366','Saima Khan','01386334826','$2y$10$qReGwAszKVsz8f.FnaDX0uDWjzFm2C5yewJKYWMIJL9W5vCJEr3VW'),('E104','Nusrat Karim','CSE','7th','nusrat123@gmail.com','0165798568','Salma Begum','01786334826','$2y$10$AsxLkJKYDG3HrCsVF1PzEu1PQfgaRpFov3ZAm9J8KPBGjPws.pomi'),('E105','Samrina Sultana','AI','1st','samrina07@gmail.com','0165234568','Monira Sultana','01639002401','$2y$10$oJjLnozZlB25eBj3bDqUlu45YLiJlqDw60rZSLoyUSE8Pvr6aQ.ia'),('E106','Syeda Nur','English','8th','syeda34@gmail.com','01638507528','Diya Anjum','01868304741','$2y$10$YjCW7NRKMYvoSfOEtNft9utrXiZm5Rwfo79RGqEV2es4XFy3/MtQG'),('E107','Mahira Kabir','Mathematics','4th','mahira0982@gmail.com','01847220951','Ayesha Kabir','01960448736','$2y$10$oER6AC.TOrasIzgsD8BAtuj62MVMOJggOK2YTbiuPTSlbUaYigrcS'),('E108','Ruzaina Mahmud','CSE','1st','ruzaina123@gmail.com','01847220275','Samira Sultana','01901448736','$2y$10$IClYJU4urqRhjKwrhFBTf.aAMK7Q9ItvnwQmKA84SLByKALat6xwO'),('E109','Ferdous','CCE','5th','fer123@gmail.com','01847220951','Jashim Uddin','01901448736','$2y$10$ORJET5h.BqRHdk2AnLPnVuJFbhLp4n/ILMlahWCOXNi.sOgrHP2Te'),('E110','Monira','English','1st','monira78@gmail.com','01847220678','Hosnera','01960448098','$2y$10$Kzs0kmut0GUZ3q3uyM8XieR/3NR/vei1nyjhbe4JAlVG8.IfN5Q8K'),('E111','Sumaiya Hoque','Arabic Literature','5th','sumaiya70@gmail.com','01847480275','Affifa Hoque','01960428098','$2y$10$Dd63t13joV78SwgdpN4gZe5.mN9Rk04zvlF32TB.dUaQgx/hBL1zy');
/*!40000 ALTER TABLE `student` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-07  1:31:58
