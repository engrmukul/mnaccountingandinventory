-- MySQL dump 10.13  Distrib 8.0.43, for Linux (x86_64)
--
-- Host: localhost    Database: accinv
-- ------------------------------------------------------
-- Server version	8.0.43-0ubuntu0.24.04.1

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `chart_of_accounts`
--

DROP TABLE IF EXISTS `chart_of_accounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `chart_of_accounts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` int NOT NULL DEFAULT '0',
  `type` int NOT NULL DEFAULT '0',
  `sub_type` int NOT NULL DEFAULT '0',
  `parent` int NOT NULL DEFAULT '0',
  `is_enabled` int NOT NULL DEFAULT '1',
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=115 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chart_of_accounts`
--

LOCK TABLES `chart_of_accounts` WRITE;
/*!40000 ALTER TABLE `chart_of_accounts` DISABLE KEYS */;
INSERT INTO `chart_of_accounts` VALUES (1,'Current Asset',1060,1,1,0,1,NULL,1,'2025-07-08 20:59:24','2025-07-08 20:59:24'),(2,'Inventory Asset',1065,1,2,0,1,NULL,1,'2025-07-08 20:59:24','2025-07-08 20:59:24'),(3,'Non-current Asset',1200,1,3,0,1,NULL,1,'2025-07-08 20:59:24','2025-07-08 20:59:24'),(4,'Current Liabilities',1205,2,4,0,1,NULL,1,'2025-07-08 20:59:24','2025-07-08 20:59:24'),(5,'Long Term Liabilities',1510,2,5,0,1,NULL,1,'2025-07-08 20:59:24','2025-07-08 20:59:24'),(6,'Share Capital',1520,2,6,0,1,NULL,1,'2025-07-08 20:59:24','2025-07-08 20:59:24'),(7,'Retained Earnings',1530,2,7,0,1,NULL,1,'2025-07-08 20:59:24','2025-07-08 20:59:24'),(8,'General Fund',1540,3,8,0,1,NULL,1,'2025-07-08 20:59:24','2025-07-08 20:59:24'),(9,'Member subscription',1550,4,9,0,1,NULL,1,'2025-07-08 20:59:24','2025-07-08 20:59:24'),(10,'Other Revenue',1810,4,10,0,1,NULL,1,'2025-07-08 20:59:24','2025-07-08 20:59:24'),(11,'Costs of Goods Sold',1820,5,11,0,1,NULL,1,'2025-07-08 20:59:24','2025-07-08 20:59:24'),(12,'Salary & Allowances',1825,6,12,0,1,NULL,1,'2025-07-08 20:59:24','2025-07-08 20:59:24'),(13,'General and Administrative expenses',1840,6,13,0,1,NULL,1,'2025-07-08 20:59:24','2025-07-08 20:59:24'),(14,'ILO Project Fund',1845,3,15,0,1,NULL,1,'2025-07-08 20:59:24','2025-07-08 20:59:24'),(15,'Project Fund',2100,3,14,0,1,NULL,1,'2025-07-08 20:59:24','2025-07-08 20:59:24'),(16,'Income from fees',2105,4,16,0,1,NULL,1,'2025-07-08 20:59:24','2025-07-08 20:59:24'),(17,'Income from rent',2110,4,17,0,1,NULL,1,'2025-07-08 20:59:24','2025-07-08 20:59:24'),(18,'Income from 50 years, donation, sponsorship etc',2120,4,18,0,1,NULL,1,'2025-07-08 20:59:24','2025-07-08 20:59:24'),(19,'Income from general items',2130,4,19,0,1,NULL,1,'2025-07-08 20:59:24','2025-07-08 20:59:24'),(20,'Income from interest',2140,4,20,0,1,NULL,1,'2025-07-08 20:59:24','2025-07-08 20:59:24'),(21,'Income from sponsor - Kmon Budget Chai & others',2145,4,21,0,1,NULL,1,'2025-07-08 20:59:24','2025-07-08 20:59:24'),(22,'Others Income',2150,4,22,0,1,NULL,1,'2025-07-08 20:59:24','2025-07-08 20:59:24'),(23,'General Expense',2151,6,23,0,1,NULL,1,'2025-07-08 20:59:24','2025-07-08 20:59:24'),(24,'Meeting Expense',2152,6,24,0,1,NULL,1,'2025-07-08 20:59:24','2025-07-08 20:59:24'),(25,'Repaire & Maintanance',2153,6,25,0,1,NULL,1,'2025-07-08 20:59:24','2025-07-08 20:59:24'),(26,'Office Utilites',2154,6,26,0,1,NULL,1,'2025-07-08 20:59:24','2025-07-08 20:59:24'),(27,'Bank Charges',2155,6,27,0,1,NULL,1,'2025-07-08 20:59:24','2025-07-08 20:59:24'),(28,'Donation & fees',2160,6,28,0,1,NULL,1,'2025-07-08 20:59:24','2025-07-08 20:59:24'),(29,'Annual International Subscription',2210,6,29,0,1,NULL,1,'2025-07-08 20:59:24','2025-07-08 20:59:24'),(30,'VAT & TDS',2220,6,30,0,1,NULL,1,'2025-07-08 20:59:24','2025-07-08 20:59:24'),(113,'Seminer & Conference',0,6,31,0,1,NULL,0,NULL,NULL),(114,'Property , Plant and Equipement',106010,1,3,4,1,'Property , Plant and Equipement',1,'2025-09-29 08:36:54','2025-09-29 08:36:54');
/*!40000 ALTER TABLE `chart_of_accounts` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2025-09-29 14:39:06
