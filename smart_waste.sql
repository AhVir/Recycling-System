-- MariaDB dump 10.19  Distrib 10.4.28-MariaDB, for Linux (x86_64)
--
-- Host: 127.0.0.1    Database: smart_waste
-- ------------------------------------------------------
-- Server version	10.4.28-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `center_collection_requests`
--

DROP TABLE IF EXISTS `center_collection_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `center_collection_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `center_id` int(11) NOT NULL,
  `waste_type` varchar(50) NOT NULL,
  `weight_kg` decimal(10,2) DEFAULT NULL,
  `estimated_value_bdt` decimal(12,2) DEFAULT NULL,
  `requested_date` date NOT NULL,
  `time_slot` varchar(50) DEFAULT NULL,
  `slots` int(11) NOT NULL DEFAULT 1,
  `notes` varchar(255) DEFAULT NULL,
  `status` enum('PENDING','APPROVED','ASSIGNED','COMPLETED','REJECTED') NOT NULL DEFAULT 'PENDING',
  `assigned_collector_id` int(11) DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `assigned_zone_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `center_id` (`center_id`),
  KEY `assigned_collector_id` (`assigned_collector_id`),
  KEY `approved_by` (`approved_by`),
  KEY `idx_center_collection_assigned_zone` (`assigned_zone_id`),
  CONSTRAINT `center_collection_requests_ibfk_1` FOREIGN KEY (`center_id`) REFERENCES `users` (`id`),
  CONSTRAINT `center_collection_requests_ibfk_2` FOREIGN KEY (`assigned_collector_id`) REFERENCES `users` (`id`),
  CONSTRAINT `center_collection_requests_ibfk_3` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_center_collection_assigned_zone` FOREIGN KEY (`assigned_zone_id`) REFERENCES `pickup_zones` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `center_collection_requests`
--

LOCK TABLES `center_collection_requests` WRITE;
/*!40000 ALTER TABLE `center_collection_requests` DISABLE KEYS */;
INSERT INTO `center_collection_requests` VALUES (17,64,'Sorted plastic',40.00,1800.00,'2026-05-20','11:00 - 12:00',1,'Collector transfer from Mirpur','ASSIGNED',61,1,'2026-05-09 20:04:40',23),(18,66,'Paper bundles',25.00,950.00,'2026-05-21','02:00 - 03:00',1,'Uttara center transfer','ASSIGNED',62,1,'2026-05-09 20:04:40',24),(19,68,'Paper',198.00,7888.00,'2026-05-20','02:00 - 03:00',1,'','ASSIGNED',60,NULL,'2026-05-09 20:54:52',30);
/*!40000 ALTER TABLE `center_collection_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `collector_ratings`
--

DROP TABLE IF EXISTS `collector_ratings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `collector_ratings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pickup_request_id` int(11) NOT NULL,
  `resident_id` int(11) NOT NULL,
  `collector_id` int(11) NOT NULL,
  `rating` tinyint(4) NOT NULL,
  `comment` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_rating_request` (`pickup_request_id`),
  KEY `resident_id` (`resident_id`),
  KEY `collector_id` (`collector_id`),
  CONSTRAINT `collector_ratings_ibfk_1` FOREIGN KEY (`pickup_request_id`) REFERENCES `pickup_requests` (`id`),
  CONSTRAINT `collector_ratings_ibfk_2` FOREIGN KEY (`resident_id`) REFERENCES `users` (`id`),
  CONSTRAINT `collector_ratings_ibfk_3` FOREIGN KEY (`collector_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `collector_ratings`
--

LOCK TABLES `collector_ratings` WRITE;
/*!40000 ALTER TABLE `collector_ratings` DISABLE KEYS */;
/*!40000 ALTER TABLE `collector_ratings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `intake_records`
--

DROP TABLE IF EXISTS `intake_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `intake_records` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `center_id` int(11) NOT NULL,
  `collector_id` int(11) NOT NULL,
  `pickup_request_id` int(11) DEFAULT NULL,
  `waste_type` varchar(100) NOT NULL,
  `weight_kg` decimal(10,2) DEFAULT NULL,
  `received_date` date NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_intake_center_date` (`center_id`,`received_date`),
  KEY `idx_intake_collector` (`collector_id`),
  KEY `idx_intake_pickup_request` (`pickup_request_id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `intake_records`
--

LOCK TABLES `intake_records` WRITE;
/*!40000 ALTER TABLE `intake_records` DISABLE KEYS */;
INSERT INTO `intake_records` VALUES (3,64,60,29,'Plastic bottles',18.50,'2026-05-10','Received from resident pickup REQ-29','2026-05-09 20:04:40'),(4,65,61,34,'Metal cans',11.20,'2026-05-10','Received from resident pickup REQ-34','2026-05-09 20:04:40'),(5,65,61,37,'Tin cans',7.40,'2026-05-10','Received from collector after resident pickup','2026-05-09 20:05:50');
/*!40000 ALTER TABLE `intake_records` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `messages`
--

DROP TABLE IF EXISTS `messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `pickup_request_id` int(11) DEFAULT NULL,
  `body` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `read_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sender_id` (`sender_id`),
  KEY `receiver_id` (`receiver_id`),
  KEY `pickup_request_id` (`pickup_request_id`),
  CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`),
  CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`),
  CONSTRAINT `messages_ibfk_3` FOREIGN KEY (`pickup_request_id`) REFERENCES `pickup_requests` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=38 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `messages`
--

LOCK TABLES `messages` WRITE;
/*!40000 ALTER TABLE `messages` DISABLE KEYS */;
INSERT INTO `messages` VALUES (22,1,52,NULL,'Your Dhanmondi pickup has been assigned to Rakib Hasan.','2026-05-09 20:04:40',NULL),(23,52,60,29,'I will keep the bottles near the building gate.','2026-05-09 20:04:40',NULL),(24,60,52,29,'Collected and sending to Dhaka Green Recycle Center.','2026-05-09 20:04:40',NULL),(25,60,64,NULL,'I delivered the plastic bottle batch from Dhanmondi.','2026-05-09 20:04:40',NULL),(26,64,60,NULL,'Intake received. We will process it today.','2026-05-09 20:04:40',NULL),(27,65,1,NULL,'EcoCycle Mirpur processed today’s metal batch.','2026-05-09 20:04:40','2026-05-10 02:06:13'),(28,61,1,NULL,'Mirpur route is active and on schedule.','2026-05-09 20:04:40','2026-05-10 02:06:13'),(29,1,53,NULL,'Admin confirming Mirpur pickup completion.','2026-05-09 20:06:13','2026-05-10 02:06:38'),(30,1,61,NULL,'Please close the Mirpur delivery log.','2026-05-09 20:06:13','2026-05-10 02:06:13'),(31,1,65,NULL,'EcoCycle Mirpur intake verified.','2026-05-09 20:06:13','2026-05-10 02:06:13'),(32,53,61,37,'Thank you for collecting the tin cans.','2026-05-09 20:06:13',NULL),(33,61,1,NULL,'Mirpur delivery and intake are complete.','2026-05-09 20:06:13',NULL),(34,65,1,NULL,'EcoCycle processed the tin cans batch.','2026-05-09 20:06:13',NULL),(35,61,65,NULL,'Delivered 7.40 kg tin cans to EcoCycle.','2026-05-09 20:06:31','2026-05-10 02:06:31'),(36,65,61,NULL,'Tin cans intake matched the delivery note.','2026-05-09 20:06:31',NULL),(37,53,1,NULL,'Support question about Mirpur recycling status.','2026-05-09 20:06:38',NULL);
/*!40000 ALTER TABLE `messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `body` varchar(255) NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=147 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES (113,52,'Pickup Schedule Updated','Your smart waste pickup request is active for Dhanmondi.',0,'2026-05-09 20:04:40'),(114,53,'Pickup Schedule Updated','Your smart waste pickup request is active for Mirpur.',0,'2026-05-09 20:04:40'),(115,54,'Pickup Schedule Updated','Your smart waste pickup request is active for Uttara.',0,'2026-05-09 20:04:40'),(116,55,'Pickup Schedule Updated','Your smart waste pickup request is active for Mohammadpur.',0,'2026-05-09 20:04:40'),(117,56,'Pickup Schedule Updated','Your smart waste pickup request is active for Bashundhara.',0,'2026-05-09 20:04:41'),(118,57,'Pickup Schedule Updated','Your smart waste pickup request is active for Badda.',0,'2026-05-09 20:04:41'),(119,58,'Pickup Schedule Updated','Your smart waste pickup request is active for Gulshan.',0,'2026-05-09 20:04:41'),(120,59,'Pickup Schedule Updated','Your smart waste pickup request is active for Banani.',0,'2026-05-09 20:04:41'),(121,64,'Center Workflow Updated','Dhaka Green Recycle Center has updated intake and recycling records.',0,'2026-05-09 20:04:41'),(122,65,'Center Workflow Updated','EcoCycle Mirpur has updated intake and recycling records.',0,'2026-05-09 20:04:41'),(123,66,'Center Workflow Updated','Uttara Recycling Hub has updated intake and recycling records.',0,'2026-05-09 20:04:41'),(124,67,'Center Workflow Updated','Green Earth BD has updated intake and recycling records.',0,'2026-05-09 20:04:41'),(125,1,'New Pickup Request','A resident submitted a pickup request.',0,'2026-05-09 20:05:50'),(126,61,'New Pickup Assigned','A new pickup request has been assigned to you.',0,'2026-05-09 20:05:50'),(127,53,'Pickup Assigned','Your pickup request has been assigned to a collector.',0,'2026-05-09 20:05:50'),(128,53,'Collector On The Way','Your collector is on the way.',0,'2026-05-09 20:05:50'),(129,53,'Collector Arrived','Your collector has arrived.',0,'2026-05-09 20:05:50'),(130,53,'Pickup Completed','Your pickup has been completed.',0,'2026-05-09 20:05:50'),(131,65,'Waste Intake Logged','A collector sent waste to your recycling center.',0,'2026-05-09 20:05:50'),(132,53,'Waste Sent To Center','Your collected waste has been sent to a recycling center.',0,'2026-05-09 20:05:50'),(133,1,'Resident Support Message','A resident sent a support message.',0,'2026-05-09 20:06:38'),(134,1,'Account Approval Needed','Center 01 submitted verification for admin approval.',0,'2026-05-09 20:22:51'),(135,63,'New Pickup Assigned','A new pickup request has been assigned to you.',0,'2026-05-09 20:41:08'),(136,59,'Pickup Assigned','Your pickup request has been assigned to a collector.',0,'2026-05-09 20:41:08'),(137,1,'New Pickup Request','A resident submitted a pickup request.',0,'2026-05-09 20:44:27'),(138,63,'New Pickup Assigned','A new pickup request has been assigned to you.',0,'2026-05-09 20:44:49'),(139,69,'Pickup Assigned','Your pickup request has been assigned to a collector.',0,'2026-05-09 20:44:49'),(140,68,'Account Approved','Your account has been approved. You can now sign in.',0,'2026-05-09 20:54:13'),(141,1,'Center Pickup Request','A recycling center requested a collector.',0,'2026-05-09 20:54:52'),(142,60,'Center Pickup Assigned','A center pickup has been assigned to you for 02:00 - 03:00.',0,'2026-05-09 20:56:33'),(143,68,'Collection Slot Scheduled','A collector has been assigned for 02:00 - 03:00.',0,'2026-05-09 20:56:33'),(144,1,'New Pickup Request','A resident submitted a pickup request.',0,'2026-05-14 18:51:42'),(145,60,'New Pickup Assigned','A new pickup request has been assigned to you.',0,'2026-05-14 18:52:16'),(146,69,'Pickup Assigned','Your pickup request has been assigned to a collector.',0,'2026-05-14 18:52:16');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pending_users`
--

DROP TABLE IF EXISTS `pending_users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pending_users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `email` varchar(190) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('waste-collector','recycling-center') NOT NULL,
  `status` enum('PENDING','APPROVED','DECLINED') NOT NULL DEFAULT 'PENDING',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pending_users`
--

LOCK TABLES `pending_users` WRITE;
/*!40000 ALTER TABLE `pending_users` DISABLE KEYS */;
/*!40000 ALTER TABLE `pending_users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pickup_requests`
--

DROP TABLE IF EXISTS `pickup_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pickup_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `resident_id` int(11) NOT NULL,
  `zone_id` int(11) NOT NULL,
  `pickup_type` enum('ONE_TIME','RECURRING') NOT NULL DEFAULT 'ONE_TIME',
  `waste_type` varchar(50) DEFAULT NULL,
  `pickup_date` date DEFAULT NULL,
  `preferred_time_slot` varchar(50) DEFAULT NULL,
  `frequency` enum('DAILY','WEEKLY') DEFAULT NULL,
  `address_note` varchar(255) DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `status` enum('PENDING','ASSIGNED','ON_THE_WAY','ARRIVED','COLLECTED','CANCELLED') NOT NULL DEFAULT 'PENDING',
  `assigned_collector_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `destination_center_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `resident_id` (`resident_id`),
  KEY `zone_id` (`zone_id`),
  KEY `assigned_collector_id` (`assigned_collector_id`),
  KEY `idx_pickup_destination_center` (`destination_center_id`),
  CONSTRAINT `fk_pickup_destination_center` FOREIGN KEY (`destination_center_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pickup_requests_ibfk_1` FOREIGN KEY (`resident_id`) REFERENCES `users` (`id`),
  CONSTRAINT `pickup_requests_ibfk_2` FOREIGN KEY (`zone_id`) REFERENCES `pickup_zones` (`id`),
  CONSTRAINT `pickup_requests_ibfk_3` FOREIGN KEY (`assigned_collector_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=40 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pickup_requests`
--

LOCK TABLES `pickup_requests` WRITE;
/*!40000 ALTER TABLE `pickup_requests` DISABLE KEYS */;
INSERT INTO `pickup_requests` VALUES (29,52,22,'ONE_TIME','Plastic bottles','2026-05-12','09:00 - 10:00',NULL,'Dhanmondi pickup point','Dhanmondi pickup point','COLLECTED',60,'2026-05-01 20:04:40','2026-05-09 20:04:40',64),(30,53,23,'RECURRING','Household organic waste','2026-05-13','10:00 - 11:00',NULL,'Mirpur pickup point','Mirpur pickup point','ARRIVED',61,'2026-05-02 20:04:40','2026-05-09 20:04:40',NULL),(31,54,24,'ONE_TIME','Paper and cardboard','2026-05-14','11:00 - 12:00',NULL,'Uttara pickup point','Uttara pickup point','ON_THE_WAY',62,'2026-05-03 20:04:40','2026-05-09 20:04:40',NULL),(32,55,25,'RECURRING','Mixed recyclable waste','2026-05-15','02:00 - 03:00',NULL,'Mohammadpur pickup point','Mohammadpur pickup point','ASSIGNED',63,'2026-05-04 20:04:40','2026-05-09 20:04:40',NULL),(33,56,26,'ONE_TIME','Glass bottles','2026-05-16','03:00 - 04:00',NULL,'Bashundhara pickup point','Bashundhara pickup point','PENDING',NULL,'2026-05-05 20:04:40','2026-05-09 20:04:40',NULL),(34,57,27,'ONE_TIME','Metal cans','2026-05-17','09:00 - 10:00',NULL,'Badda pickup point','Badda pickup point','COLLECTED',61,'2026-05-06 20:04:40','2026-05-09 20:04:40',65),(35,58,28,'RECURRING','Plastic packaging','2026-05-18','10:00 - 11:00',NULL,'Gulshan pickup point','Gulshan pickup point','ASSIGNED',62,'2026-05-07 20:04:40','2026-05-09 20:04:40',NULL),(36,59,29,'ONE_TIME','Old newspapers','2026-05-19','11:00 - 12:00',NULL,'Banani pickup point','Banani pickup point','ASSIGNED',63,'2026-05-08 20:04:40','2026-05-09 20:41:08',NULL),(37,53,23,'ONE_TIME','Tin cans','2026-05-22','04:00 - 05:00',NULL,'Mirpur DOHS gate pickup','Mirpur DOHS gate pickup','COLLECTED',61,'2026-05-09 20:05:50','2026-05-09 20:05:50',65),(38,69,25,'ONE_TIME','Paper','2026-05-19','12:00-01:00',NULL,'Urgent Please!','Urgent Please!','ASSIGNED',63,'2026-05-09 20:44:27','2026-05-09 20:44:49',NULL),(39,69,26,'ONE_TIME','Fluid','2026-05-29','12:00-01:00',NULL,'d','d','ASSIGNED',60,'2026-05-14 18:51:42','2026-05-14 18:52:16',NULL);
/*!40000 ALTER TABLE `pickup_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pickup_zones`
--

DROP TABLE IF EXISTS `pickup_zones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pickup_zones` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `city` varchar(120) NOT NULL,
  `status` enum('PENDING','APPROVED','REJECTED') NOT NULL DEFAULT 'PENDING',
  `requested_by` int(11) NOT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `requested_by` (`requested_by`),
  KEY `approved_by` (`approved_by`),
  CONSTRAINT `pickup_zones_ibfk_1` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`),
  CONSTRAINT `pickup_zones_ibfk_2` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pickup_zones`
--

LOCK TABLES `pickup_zones` WRITE;
/*!40000 ALTER TABLE `pickup_zones` DISABLE KEYS */;
INSERT INTO `pickup_zones` VALUES (22,'Dhanmondi','Dhaka','APPROVED',1,1,'2026-05-10 02:04:40','2026-05-09 20:04:40'),(23,'Mirpur','Dhaka','APPROVED',1,1,'2026-05-10 02:04:40','2026-05-09 20:04:40'),(24,'Uttara','Dhaka','APPROVED',1,1,'2026-05-10 02:04:40','2026-05-09 20:04:40'),(25,'Mohammadpur','Dhaka','APPROVED',1,1,'2026-05-10 02:04:40','2026-05-09 20:04:40'),(26,'Bashundhara','Dhaka','APPROVED',1,1,'2026-05-10 02:04:40','2026-05-09 20:04:40'),(27,'Badda','Dhaka','APPROVED',1,1,'2026-05-10 02:04:40','2026-05-09 20:04:40'),(28,'Gulshan','Dhaka','APPROVED',1,1,'2026-05-10 02:04:40','2026-05-09 20:04:40'),(29,'Banani','Dhaka','APPROVED',1,1,'2026-05-10 02:04:40','2026-05-09 20:04:40'),(30,'Farmgate','Dhaka','APPROVED',1,1,'2026-05-10 02:04:40','2026-05-09 20:04:40');
/*!40000 ALTER TABLE `pickup_zones` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `recycling_records`
--

DROP TABLE IF EXISTS `recycling_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `recycling_records` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `center_id` int(11) NOT NULL,
  `pickup_request_id` int(11) DEFAULT NULL,
  `waste_type` varchar(50) NOT NULL,
  `weight_kg` decimal(10,2) NOT NULL,
  `revenue_bdt` decimal(12,2) DEFAULT 0.00,
  `notes` varchar(255) DEFAULT NULL,
  `recorded_at` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `center_id` (`center_id`),
  KEY `pickup_request_id` (`pickup_request_id`),
  CONSTRAINT `recycling_records_ibfk_1` FOREIGN KEY (`center_id`) REFERENCES `users` (`id`),
  CONSTRAINT `recycling_records_ibfk_2` FOREIGN KEY (`pickup_request_id`) REFERENCES `pickup_requests` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `recycling_records`
--

LOCK TABLES `recycling_records` WRITE;
/*!40000 ALTER TABLE `recycling_records` DISABLE KEYS */;
INSERT INTO `recycling_records` VALUES (12,64,29,'Plastic bottles',15.80,1260.00,'Processed into clean PET flakes','2026-05-10','2026-05-09 20:04:40'),(13,65,34,'Metal cans',9.60,840.00,'Sorted and compacted for resale','2026-05-10','2026-05-09 20:04:40'),(14,66,NULL,'Paper and cardboard',21.50,730.00,'Pulping batch completed','2026-05-09','2026-05-09 20:04:40'),(15,67,NULL,'Mixed plastic',13.20,980.00,'Washed and separated by grade','2026-05-08','2026-05-09 20:04:40'),(16,65,NULL,'Tin cans',6.80,560.00,'Processed Mirpur delivered tin cans','2026-05-09','2026-05-09 20:06:02');
/*!40000 ALTER TABLE `recycling_records` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `task_updates`
--

DROP TABLE IF EXISTS `task_updates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `task_updates` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pickup_request_id` int(11) NOT NULL,
  `collector_id` int(11) NOT NULL,
  `status` enum('ASSIGNED','ON_THE_WAY','ARRIVED','COLLECTED','SENT_TO_CENTER') NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `destination_center_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pickup_request_id` (`pickup_request_id`),
  KEY `collector_id` (`collector_id`),
  KEY `idx_task_updates_destination_center` (`destination_center_id`),
  CONSTRAINT `fk_task_update_destination_center` FOREIGN KEY (`destination_center_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `task_updates_ibfk_1` FOREIGN KEY (`pickup_request_id`) REFERENCES `pickup_requests` (`id`),
  CONSTRAINT `task_updates_ibfk_2` FOREIGN KEY (`collector_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=77 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `task_updates`
--

LOCK TABLES `task_updates` WRITE;
/*!40000 ALTER TABLE `task_updates` DISABLE KEYS */;
INSERT INTO `task_updates` VALUES (52,29,60,'ASSIGNED','Collector assigned to pickup request',NULL,'2026-05-02 20:04:40',NULL),(53,29,60,'ON_THE_WAY','Collector started route',NULL,'2026-05-09 14:04:40',NULL),(54,29,60,'ARRIVED','Collector arrived at pickup location',NULL,'2026-05-09 15:04:40',NULL),(55,29,60,'COLLECTED','Proof uploaded successfully',NULL,'2026-05-09 16:04:40',NULL),(56,29,60,'SENT_TO_CENTER','Waste sent to Dhaka Green Recycle Center',NULL,'2026-05-09 17:04:40',64),(57,30,61,'ASSIGNED','Collector assigned to pickup request',NULL,'2026-05-03 20:04:40',NULL),(58,30,61,'ON_THE_WAY','Collector started route',NULL,'2026-05-09 13:04:40',NULL),(59,30,61,'ARRIVED','Collector arrived at pickup location',NULL,'2026-05-09 14:04:40',NULL),(60,31,62,'ASSIGNED','Collector assigned to pickup request',NULL,'2026-05-04 20:04:40',NULL),(61,31,62,'ON_THE_WAY','Collector started route',NULL,'2026-05-09 12:04:40',NULL),(62,32,63,'ASSIGNED','Collector assigned to pickup request',NULL,'2026-05-05 20:04:40',NULL),(63,34,61,'ASSIGNED','Collector assigned to pickup request',NULL,'2026-05-07 20:04:40',NULL),(64,34,61,'ON_THE_WAY','Collector started route',NULL,'2026-05-09 09:04:40',NULL),(65,34,61,'ARRIVED','Collector arrived at pickup location',NULL,'2026-05-09 10:04:40',NULL),(66,34,61,'COLLECTED','Proof uploaded successfully',NULL,'2026-05-09 11:04:40',NULL),(67,34,61,'SENT_TO_CENTER','Waste sent to EcoCycle Mirpur',NULL,'2026-05-09 12:04:40',65),(68,35,62,'ASSIGNED','Collector assigned to pickup request',NULL,'2026-05-08 20:04:40',NULL),(69,37,61,'ASSIGNED','Collector assigned to pickup request',NULL,'2026-05-09 20:05:50',NULL),(70,37,61,'ON_THE_WAY','Collector started route',NULL,'2026-05-09 20:05:50',NULL),(71,37,61,'ARRIVED','Collector arrived at pickup location',NULL,'2026-05-09 20:05:50',NULL),(72,37,61,'COLLECTED','Proof uploaded successfully','uploads/1778357150-946627d5.png','2026-05-09 20:05:50',NULL),(73,37,61,'SENT_TO_CENTER','Waste sent to EcoCycle Mirpur',NULL,'2026-05-09 20:05:50',65),(74,36,63,'ASSIGNED','Collector assigned to pickup request',NULL,'2026-05-09 20:41:08',NULL),(75,38,63,'ASSIGNED','Collector assigned to pickup request',NULL,'2026-05-09 20:44:49',NULL),(76,39,60,'ASSIGNED','Collector assigned to pickup request',NULL,'2026-05-14 18:52:16',NULL);
/*!40000 ALTER TABLE `task_updates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `email` varchar(190) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `role` enum('admin','resident','waste-collector','center') NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `approval_status` enum('PENDING','APPROVED','DECLINED') NOT NULL DEFAULT 'APPROVED',
  `verification_document` varchar(255) DEFAULT NULL,
  `worker_id` varchar(120) DEFAULT NULL,
  `organization_name` varchar(150) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=70 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Smart Waste Admin','admin@test.com','$2y$12$grPwuYnK7xQtRhLb0KTjYONHQy44gCwYzAnKlyvPU7ztGC/rP1QSe',NULL,NULL,NULL,'admin',1,'2026-05-08 18:02:51','2026-05-14 18:38:06','APPROVED',NULL,NULL,NULL),(52,'Tanvir Ahmed','resident1@smartwaste.test','$2y$12$erQe5jnG7qyLMcoRD3aGeemdA9LSxWA3evv7uL/KgY36eevvj/Cie',NULL,NULL,NULL,'resident',1,'2026-05-09 20:04:37','2026-05-14 18:38:06','APPROVED',NULL,NULL,NULL),(53,'Samiul Islam','resident2@smartwaste.test','$2y$12$efxAfVcRWfEa3VM7dqna4uYLUvBIXjUScx.mglerhclZ0kaNHj/kW',NULL,NULL,NULL,'resident',1,'2026-05-09 20:04:37','2026-05-14 18:38:06','APPROVED',NULL,NULL,NULL),(54,'Faria Rahman','resident3@smartwaste.test','$2y$12$EV.7f.R1UOS/QZEyDy8IduJViDTNXvV0B90xuq6Y.kvoi5zQJVAye',NULL,NULL,NULL,'resident',1,'2026-05-09 20:04:37','2026-05-14 18:38:06','APPROVED',NULL,NULL,NULL),(55,'Nusrat Jahan','resident4@smartwaste.test','$2y$12$NosEL9/4S7F6ZKhsDTikNOMFlhxYylfWMb.Dgxwks/Ej2k85JkbXW',NULL,NULL,NULL,'resident',1,'2026-05-09 20:04:38','2026-05-14 18:38:06','APPROVED',NULL,NULL,NULL),(56,'Adnan Karim','resident5@smartwaste.test','$2y$12$m8mmdZ7EpPDfz2UIpVkYieTmLw67CbmAD7LwEhBohL4HhAVqgmX1S',NULL,NULL,NULL,'resident',1,'2026-05-09 20:04:38','2026-05-14 18:38:06','APPROVED',NULL,NULL,NULL),(57,'Sadia Islam','resident6@smartwaste.test','$2y$12$OC0WTQnM/hnZZcr4t95CE.c3NnAgWQpsvO3ZIl4E8NFwjY3bJykZa',NULL,NULL,NULL,'resident',1,'2026-05-09 20:04:38','2026-05-14 18:38:06','APPROVED',NULL,NULL,NULL),(58,'Mahin Chowdhury','resident7@smartwaste.test','$2y$12$dIV2M4uX4Jz/3htaYTWhi.kdRnt6uMqNX63aHiw5FUgLb3SfqynZm',NULL,NULL,NULL,'resident',1,'2026-05-09 20:04:38','2026-05-14 18:38:06','APPROVED',NULL,NULL,NULL),(59,'Nafisa Akter','resident8@smartwaste.test','$2y$12$EyWQkaEekAgMSkEcuCk5fee80gRUMzRsKWrgtYlOYcu9u3TsNLy3G',NULL,NULL,NULL,'resident',1,'2026-05-09 20:04:39','2026-05-14 18:38:06','APPROVED',NULL,NULL,NULL),(60,'Rakib Hasan','collector1@smartwaste.test','$2y$12$8DjiBF35sod9v417AtWDOunxz3UUgaRNCCACzrtMs1R2vHct/CEYm',NULL,NULL,NULL,'waste-collector',1,'2026-05-09 20:04:39','2026-05-14 18:38:06','APPROVED',NULL,'COL-DHK-001',NULL),(61,'Imran Hossain','collector2@smartwaste.test','$2y$12$H4kXnweaxhbKTTkWLIO6Au/lbD53V5sBUq4y3esE.qHKUwoGWY1S6',NULL,NULL,NULL,'waste-collector',1,'2026-05-09 20:04:39','2026-05-14 18:38:06','APPROVED',NULL,'COL-DHK-002',NULL),(62,'Shuvo Das','collector3@smartwaste.test','$2y$12$p/2vR6OayyqEvX/D97ZxyOPK7eqHAywreyH0iHsGMVjdD66LIy0Y.',NULL,NULL,NULL,'waste-collector',1,'2026-05-09 20:04:39','2026-05-14 18:38:06','APPROVED',NULL,'COL-DHK-003',NULL),(63,'Hasan Mahmud','collector4@smartwaste.test','$2y$12$oqUk3wxj/r25pzRTwgTNBOu77oRPYDNU0RTWgwQDS7YAQN1mzPKX.',NULL,NULL,NULL,'waste-collector',1,'2026-05-09 20:04:40','2026-05-14 18:38:06','APPROVED',NULL,'COL-DHK-004',NULL),(64,'Dhaka Green Recycle Center','center1@smartwaste.test','$2y$12$JG94AtZDWXKpLsPr7JQrLuPpuN9JKkw.bVU6mgKnAR5jsD9B2ANAW',NULL,NULL,NULL,'center',1,'2026-05-09 20:04:40','2026-05-14 18:38:06','APPROVED',NULL,'RC-DHK-001','Dhaka Green Recycle Center'),(65,'EcoCycle Mirpur','center2@smartwaste.test','$2y$12$uLX/u773I44zQloTpNWvTujJoAGgBzTVdb1f5s5deXd1foAfKJDTO',NULL,NULL,NULL,'center',1,'2026-05-09 20:04:40','2026-05-14 18:38:06','APPROVED',NULL,'RC-DHK-002','EcoCycle Mirpur'),(66,'Uttara Recycling Hub','center3@smartwaste.test','$2y$12$nA93tBcy/scLwoC2hZnQaeTJoLiv5vEZxX7IQGDKDCtsEP7RCCvXG',NULL,NULL,NULL,'center',1,'2026-05-09 20:04:40','2026-05-14 18:38:06','APPROVED',NULL,'RC-DHK-003','Uttara Recycling Hub'),(67,'Green Earth BD','center4@smartwaste.test','$2y$12$RAch6YNUze6mfZg7j1DJVOapTApfDALdUtNag4hvrFL4tXuhixR1y',NULL,NULL,NULL,'center',1,'2026-05-09 20:04:40','2026-05-14 18:38:06','APPROVED',NULL,'RC-DHK-004','Green Earth BD'),(68,'Center 01','center1@test.com','$2y$12$N5nwLQVRRQGG5eou9S0FD.yrw.FmrxB1hSyYZSy6oO1HjX/lmtAeu',NULL,NULL,NULL,'center',1,'2026-05-09 20:22:51','2026-05-14 18:38:06','APPROVED','uploads/verification/20260509202251-e89aa95cdcbe80db.pdf','12345','ABC'),(69,'Oshru - R1','resident1@test.com','$2y$12$FlNfYnP/jCUoTzDqcLRUf.pJKpVQEirEUcIfM.MapGhgIDNmbTK/u',NULL,NULL,NULL,'resident',1,'2026-05-09 20:43:35','2026-05-14 18:38:06','APPROVED',NULL,'','');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `zone_assignments`
--

DROP TABLE IF EXISTS `zone_assignments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `zone_assignments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `zone_id` int(11) NOT NULL,
  `collector_id` int(11) NOT NULL,
  `assigned_by` int(11) NOT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_zone_collector` (`zone_id`,`collector_id`),
  KEY `collector_id` (`collector_id`),
  KEY `assigned_by` (`assigned_by`),
  CONSTRAINT `zone_assignments_ibfk_1` FOREIGN KEY (`zone_id`) REFERENCES `pickup_zones` (`id`),
  CONSTRAINT `zone_assignments_ibfk_2` FOREIGN KEY (`collector_id`) REFERENCES `users` (`id`),
  CONSTRAINT `zone_assignments_ibfk_3` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `zone_assignments`
--

LOCK TABLES `zone_assignments` WRITE;
/*!40000 ALTER TABLE `zone_assignments` DISABLE KEYS */;
INSERT INTO `zone_assignments` VALUES (21,22,60,1,'2026-05-09 20:04:40'),(22,23,61,1,'2026-05-09 20:04:40'),(24,25,63,1,'2026-05-09 20:04:40'),(25,26,60,1,'2026-05-09 20:04:40'),(26,27,61,1,'2026-05-09 20:04:40'),(28,29,63,1,'2026-05-09 20:04:40'),(29,30,60,1,'2026-05-09 20:04:40'),(30,28,62,1,'2026-05-09 20:55:49'),(31,23,62,1,'2026-05-09 20:55:49'),(32,24,62,1,'2026-05-09 20:55:49');
/*!40000 ALTER TABLE `zone_assignments` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-05-15  1:09:04
