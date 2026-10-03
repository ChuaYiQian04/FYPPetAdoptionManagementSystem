-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 16, 2026 at 05:11 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `fyp`
--

-- --------------------------------------------------------

--
-- Table structure for table `adopter`
--

CREATE TABLE `adopter` (
  `adopterID` int(11) NOT NULL,
  `userID` int(11) NOT NULL,
  `status` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `adopter`
--

INSERT INTO `adopter` (`adopterID`, `userID`, `status`) VALUES
(1, 31, 'Active'),
(2, 32, 'Active'),
(3, 35, 'Active');

-- --------------------------------------------------------

--
-- Table structure for table `adoptionrequest`
--

CREATE TABLE `adoptionrequest` (
  `adoptionRequestID` int(11) NOT NULL,
  `adopterID` int(11) NOT NULL,
  `petID` int(11) NOT NULL,
  `staffID` int(11) NOT NULL,
  `time` time NOT NULL,
  `date` date NOT NULL,
  `status` varchar(20) NOT NULL,
  `file` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `adoptionrequest`
--

INSERT INTO `adoptionrequest` (`adoptionRequestID`, `adopterID`, `petID`, `staffID`, `time`, `date`, `status`, `file`) VALUES
(1, 1, 50, 47, '00:00:00', '0000-00-00', 'Adopted', 'req_1_1774789834_0.pdf'),
(2, 1, 10, 6, '00:00:00', '0000-00-00', 'Adopted', 'req_1_1774863881_0.pdf'),
(3, 1, 8, 6, '00:00:00', '0000-00-00', 'Adopted', 'req_1_1774869757_0.pdf'),
(4, 1, 7, 6, '00:00:00', '0000-00-00', 'Adopted', 'req_1_1775112745_0.pdf'),
(5, 1, 7, 6, '00:00:00', '0000-00-00', 'Adopted', 'req_1_1775112833_0.pdf'),
(6, 1, 6, 6, '00:00:00', '0000-00-00', 'Adopted', 'req_1_1775116175_0.png'),
(7, 1, 6, 6, '00:00:00', '0000-00-00', 'Adopted', 'req_1_1776244516_0.png'),
(8, 1, 51, 6, '00:00:00', '0000-00-00', 'Adopted', 'req_1_1776245068_0.png'),
(9, 1, 20, 30, '00:00:00', '0000-00-00', 'Adopted', 'req_1_1776245394_0.png');

-- --------------------------------------------------------

--
-- Table structure for table `appointment`
--

CREATE TABLE `appointment` (
  `appointmentID` int(11) NOT NULL,
  `adoptionRequestID` int(11) NOT NULL,
  `adopterID` int(11) NOT NULL,
  `staffID` int(11) NOT NULL,
  `time` time NOT NULL,
  `date` date NOT NULL,
  `status` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `appointment`
--

INSERT INTO `appointment` (`appointmentID`, `adoptionRequestID`, `adopterID`, `staffID`, `time`, `date`, `status`) VALUES
(1, 1, 1, 47, '13:00:00', '2026-03-30', 'Adopted'),
(2, 2, 1, 6, '15:00:00', '2026-03-31', 'Adopted'),
(3, 3, 1, 6, '13:00:00', '2026-03-31', 'Adopted'),
(4, 5, 1, 6, '15:00:00', '2026-04-03', 'Adopted'),
(5, 7, 1, 6, '09:00:00', '2026-04-16', 'Adopted'),
(6, 8, 1, 6, '13:00:00', '2026-04-16', 'Adopted'),
(7, 9, 1, 30, '09:00:00', '2026-04-16', 'Adopted');

-- --------------------------------------------------------

--
-- Table structure for table `feedback`
--

CREATE TABLE `feedback` (
  `feedbackID` int(11) NOT NULL,
  `adoptionRequestID` int(11) NOT NULL,
  `rating` int(11) NOT NULL,
  `comments` text NOT NULL,
  `createdAt` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `feedback`
--

INSERT INTO `feedback` (`feedbackID`, `adoptionRequestID`, `rating`, `comments`, `createdAt`) VALUES
(2, 1, 4, 'Testing', '2026-03-30 11:41:54'),
(6, 2, 4, 'Overall Good', '2026-03-30 11:48:37'),
(7, 7, 3, 'good!!', '2026-04-15 11:17:20');

-- --------------------------------------------------------

--
-- Table structure for table `notification`
--

CREATE TABLE `notification` (
  `notificationID` int(11) NOT NULL,
  `userID` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `message` text NOT NULL,
  `type` varchar(50) NOT NULL,
  `isRead` tinyint(1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notification`
--

INSERT INTO `notification` (`notificationID`, `userID`, `title`, `message`, `type`, `isRead`) VALUES
(1, 27, 'New Application', 'Adopter Chua Yi Qian applied for Hilda.', 'AdoptionRequest', 1),
(2, 31, 'Request Approved', 'Congratulations! Your request for Hilda is approved. You can now book your visit.', 'AdoptionUpdate', 0),
(3, 27, 'Appointment Scheduled', 'Adopter Chua Yi Qian booked a visit for Hilda on 30 Mar.', 'Appointment', 0),
(4, 31, 'Adoption Update', 'We regret to inform you that the adoption process for Hilda was rejected after the visit.', 'AdoptionUpdate', 0),
(5, 7, 'New Application', 'Adopter Chua Yi Qian applied for Coco.', 'AdoptionRequest', 1),
(6, 31, 'Request Approved', 'Congratulations! Your request for Coco is approved. You can now book your visit.', 'AdoptionUpdate', 0),
(7, 7, 'Appointment Scheduled', 'Adopter Chua Yi Qian booked a visit for Coco on 31 Mar.', 'Appointment', 1),
(8, 31, 'Adoption Update', 'We regret to inform you that the adoption process for Coco was rejected after the visit.', 'AdoptionUpdate', 0),
(9, 7, 'New Application', 'Adopter Chua Yi Qian applied for Bella.', 'AdoptionRequest', 1),
(10, 31, 'Request Approved', 'Congratulations! Your request for Bella is approved. You can now book your visit.', 'AdoptionUpdate', 0),
(11, 7, 'Appointment Scheduled', 'Adopter Chua Yi Qian booked a visit for Bella on 31 Mar.', 'Appointment', 1),
(12, 31, 'Adoption Update', 'We regret to inform you that the adoption process for Bella was rejected after the visit.', 'AdoptionUpdate', 0),
(13, 7, 'New Application', 'Adopter Chua Yi Qian applied for Simba.', 'AdoptionRequest', 1),
(14, 31, 'Request Rejected', 'Regretfully, your application for Simba was not accepted.', 'AdoptionUpdate', 0),
(15, 7, 'New Application', 'Adopter Chua Yi Qian applied for Simba.', 'AdoptionRequest', 1),
(16, 31, 'Request Approved', 'Congratulations! Your request for Simba is approved. You can now book your visit.', 'AdoptionUpdate', 0),
(17, 7, 'Appointment Scheduled', 'Adopter Chua Yi Qian booked a visit for Simba on 03 Apr.', 'Appointment', 1),
(18, 31, 'Adoption Update', 'We regret to inform you that the adoption process for Simba was rejected after the visit.', 'AdoptionUpdate', 0),
(19, 7, 'New Application', 'Adopter Chua Yi Qian applied for Daisy.', 'AdoptionRequest', 1),
(20, 31, 'Request Rejected', 'Regretfully, your application for Daisy was not accepted.', 'AdoptionUpdate', 0),
(21, 7, 'New Application', 'Adopter Chua Yi Qian applied for Daisy.', 'AdoptionRequest', 1),
(22, 31, 'Request Approved', 'Congratulations! Your request for Daisy is approved. You can now book your visit.', 'AdoptionUpdate', 0),
(23, 7, 'Appointment Scheduled', 'Adopter Chua Yi Qian booked a visit for Daisy on 16 Apr.', 'Appointment', 1),
(24, 31, 'Adoption Update', 'We regret to inform you that the adoption process for Daisy was rejected after the visit.', 'AdoptionUpdate', 0),
(25, 7, 'New Application', 'Adopter Chua Yi Qian applied for CAtCAT.', 'AdoptionRequest', 1),
(26, 31, 'Request Approved', 'Congratulations! Your request for CAtCAT is approved. You can now book your visit.', 'AdoptionUpdate', 0),
(27, 7, 'Appointment Scheduled', 'Adopter Chua Yi Qian booked a visit for CAtCAT on 16 Apr.', 'Appointment', 1),
(28, 31, 'Adoption Update', 'We regret to inform you that the adoption process for CAtCAT was rejected after the visit.', 'AdoptionUpdate', 0),
(29, 15, 'New Application', 'Adopter Chua Yi Qian applied for Zelda.', 'AdoptionRequest', 0),
(30, 31, 'Request Approved', 'Congratulations! Your request for Zelda is approved. You can now book your visit.', 'AdoptionUpdate', 0),
(31, 15, 'Appointment Scheduled', 'Adopter Chua Yi Qian booked a visit for Zelda on 16 Apr.', 'Appointment', 0),
(32, 31, 'Adoption Update', 'We regret to inform you that the adoption process for Zelda was rejected after the visit.', 'AdoptionUpdate', 0);

-- --------------------------------------------------------

--
-- Table structure for table `pet`
--

CREATE TABLE `pet` (
  `petID` int(11) NOT NULL,
  `shelterID` int(11) NOT NULL,
  `name` varchar(50) NOT NULL DEFAULT '',
  `gender` varchar(10) NOT NULL,
  `age` int(11) NOT NULL,
  `birthDate` date NOT NULL,
  `species` varchar(50) NOT NULL,
  `breed` varchar(50) NOT NULL,
  `petSize` varchar(50) NOT NULL DEFAULT 'Medium',
  `status` varchar(20) NOT NULL,
  `vaccine` varchar(255) NOT NULL,
  `medicalRecord` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pet`
--

INSERT INTO `pet` (`petID`, `shelterID`, `name`, `gender`, `age`, `birthDate`, `species`, `breed`, `petSize`, `status`, `vaccine`, `medicalRecord`) VALUES
(1, 1, 'Goldie', 'Female', 2, '2024-03-10', 'Dog', 'Golden Retriever', 'Large', 'Available', 'Full', 'Healthy, active'),
(2, 1, 'Mochi', 'Male', 1, '2025-01-15', 'Cat', 'Ragdoll', 'Medium', 'Available', 'Full', 'Calm, indoor only.'),
(3, 1, 'Cooper', 'Male', 3, '2023-06-20', 'Dog', 'Beagle', 'Medium', 'Available', 'Full', 'Neutered, high energy.'),
(4, 1, 'Luna', 'Female', 0, '2025-11-05', 'Cat', 'Tabby', 'Small', 'Available', 'Partial', 'Kitten, playful.'),
(5, 1, 'Rex', 'Male', 4, '2022-02-12', 'Dog', 'German Shepherd', 'Large', 'Available', 'Full', 'Trained, protective.'),
(6, 1, 'Daisy', 'Female', 2, '2024-05-30', 'Dog', 'Corgi', 'Small', 'Adopted', 'Full', 'Spayed, friendly.'),
(7, 1, 'Simba', 'Male', 2, '2024-08-14', 'Cat', 'Maine Coon', 'Large', 'Adopted', 'Full', 'Large size, gentle.'),
(8, 1, 'Bella', 'Female', 1, '2025-02-22', 'Dog', 'Poodle', 'Medium', 'Adopted', 'Full', 'Hypoallergenic.'),
(9, 1, 'Oliver', 'Male', 5, '2021-09-01', 'Cat', 'Siamese', 'Medium', 'Available', 'Full', 'Senior cat, quiet.'),
(10, 1, 'Coco', 'Female', 3, '2023-10-10', 'Dog', 'Dachshund', 'Small', 'Adopted', 'Full', 'Healthy, loves walks.'),
(11, 2, 'Shadow', 'Male', 2, '2024-01-01', 'Dog', 'Labrador', 'Large', 'Available', 'Full', 'Good with kids.'),
(12, 2, 'Nala', 'Female', 1, '2025-03-12', 'Cat', 'Persian', 'Medium', 'Available', 'Full', 'Requires grooming.'),
(13, 2, 'Buster', 'Male', 4, '2022-04-15', 'Dog', 'Boxer', 'Large', 'Available', 'Full', 'Athletic, active.'),
(14, 2, 'Cleo', 'Female', 2, '2024-06-22', 'Cat', 'Sphynx', 'Medium', 'Available', 'Full', 'Hairless, indoor.'),
(15, 2, 'Teddy', 'Male', 0, '2025-12-01', 'Dog', 'Pomeranian', 'Small', 'Available', 'Partial', 'Tiny puppy.'),
(16, 2, 'Sophie', 'Female', 3, '2023-08-08', 'Cat', 'Bengal', 'Medium', 'Available', 'Full', 'Very active cat.'),
(17, 2, 'Duke', 'Male', 5, '2021-02-20', 'Dog', 'Husky', 'Large', 'Available', 'Full', 'Loves cold areas.'),
(18, 2, 'Rosie', 'Female', 2, '2024-11-11', 'Dog', 'Shih Tzu', 'Small', 'Available', 'Full', 'Friendly lap dog.'),
(19, 2, 'Felix', 'Male', 1, '2025-04-05', 'Cat', 'British Shorthair', 'Medium', 'Available', 'Full', 'Healthy.'),
(20, 2, 'Zelda', 'Female', 4, '2022-07-30', 'Dog', 'Chihuahua', 'Small', 'Adopted', 'Full', 'Spunky personality.'),
(21, 3, 'Milo', 'Male', 1, '2025-02-14', 'Cat', 'Savannah', 'Large', 'Available', 'Full', 'Wild-looking, sweet.'),
(22, 3, 'Kiki', 'Female', 0, '2025-10-10', 'Cat', 'Russian Blue', 'Medium', 'Available', 'Full', 'Kitten, shy.'),
(23, 3, 'Jasper', 'Male', 2, '2024-05-05', 'Cat', 'Abyssinian', 'Medium', 'Available', 'Full', 'Playful.'),
(24, 3, 'Misty', 'Female', 3, '2023-01-20', 'Cat', 'Scottish Fold', 'Medium', 'Available', 'Full', 'Loves laps.'),
(25, 3, 'Leo', 'Male', 1, '2025-06-01', 'Cat', 'Burmese', 'Small', 'Available', 'Full', 'Affectionate.'),
(26, 3, 'Chloe', 'Female', 4, '2022-09-12', 'Cat', 'Manx', 'Medium', 'Available', 'Full', 'Tail-less, healthy.'),
(27, 3, 'Ginger', 'Female', 2, '2024-03-03', 'Cat', 'Orange Tabby', 'Medium', 'Available', 'Full', 'Very vocal.'),
(28, 3, 'Smokey', 'Male', 5, '2021-12-25', 'Cat', 'Chartreux', 'Medium', 'Available', 'Full', 'Quiet senior.'),
(29, 3, 'Penny', 'Female', 0, '2026-01-10', 'Cat', 'Munchkin', 'Small', 'Available', 'Partial', 'Short legs, cute.'),
(30, 3, 'Oscar', 'Male', 3, '2023-11-30', 'Cat', 'Oriental Shorthair', 'Medium', 'Available', 'Full', 'Energetic.'),
(31, 4, 'Rocky', 'Male', 3, '2023-02-02', 'Dog', 'Rottweiler', 'Large', 'Available', 'Full', 'Gentle giant.'),
(32, 4, 'Ruby', 'Female', 1, '2025-05-20', 'Dog', 'French Bulldog', 'Small', 'Available', 'Full', 'Healthy breeder rescue.'),
(33, 4, 'Bruno', 'Male', 4, '2022-08-15', 'Dog', 'Dalmatian', 'Large', 'Available', 'Full', 'High stamina.'),
(34, 4, 'Lady', 'Female', 2, '2024-09-01', 'Dog', 'Cocker Spaniel', 'Medium', 'Available', 'Full', 'Sweet temperament.'),
(35, 4, 'Apollo', 'Male', 2, '2024-12-12', 'Dog', 'Doberman', 'Large', 'Available', 'Full', 'Smart, alert.'),
(36, 4, 'Pepper', 'Female', 0, '2026-01-15', 'Dog', 'Jack Russell', 'Small', 'Available', 'Partial', 'Hyper puppy.'),
(37, 4, 'Sam', 'Male', 5, '2021-04-10', 'Dog', 'Border Collie', 'Medium', 'Available', 'Full', 'Work-oriented dog.'),
(38, 4, 'Zoe', 'Female', 3, '2023-03-30', 'Dog', 'Maltese', 'Small', 'Available', 'Full', 'Requires grooming.'),
(39, 4, 'Toby', 'Male', 1, '2025-06-25', 'Dog', 'Greyhound', 'Large', 'Available', 'Full', 'Retired racer.'),
(40, 4, 'Heidi', 'Female', 4, '2022-11-11', 'Dog', 'Bernese Mountain Dog', 'Large', 'Available', 'Full', 'Very large, calm.'),
(41, 5, 'Old Ben', 'Male', 10, '2016-05-05', 'Dog', 'Mixed Breed', 'Medium', 'Available', 'Full', 'Senior, low energy.'),
(42, 5, 'Gracie', 'Female', 12, '2014-08-12', 'Dog', 'Labrador', 'Large', 'Available', 'Full', 'Arthritis, sweet.'),
(43, 5, 'Barnaby', 'Male', 9, '2017-02-14', 'Dog', 'Pug', 'Small', 'Available', 'Full', 'Requires meds.'),
(44, 5, 'Martha', 'Female', 11, '2015-12-01', 'Dog', 'St. Bernard', 'Large', 'Available', 'Full', 'Loves sleeping.'),
(45, 5, 'Gus', 'Male', 8, '2018-03-10', 'Dog', 'Basset Hound', 'Medium', 'Available', 'Full', 'Loud bark, loyal.'),
(46, 5, 'Pearl', 'Female', 10, '2016-10-20', 'Dog', 'Great Dane', 'Large', 'Available', 'Full', 'Gentle senior.'),
(47, 5, 'Winston', 'Male', 13, '2013-01-01', 'Dog', 'Bull Terrier', 'Medium', 'Available', 'Full', 'Deaf, very sweet.'),
(48, 5, 'Golda', 'Female', 9, '2017-07-07', 'Dog', 'Golden Retriever', 'Large', 'Available', 'Full', 'Healthy senior.'),
(49, 5, 'Scruffy', 'Male', 8, '2018-09-09', 'Dog', 'Terrier Mix', 'Small', 'Available', 'Full', 'Still active.'),
(50, 5, 'Hilda', 'Female', 11, '2015-04-04', 'Dog', 'Newfoundland', 'Large', 'Adopted', 'Full', 'Sweet giant.'),
(51, 1, 'CAtCAT', 'Male', 4, '2022-02-01', 'Cat', 'CAT', 'Medium', 'Adopted', 'FullC', 'asdasdasdC');

-- --------------------------------------------------------

--
-- Table structure for table `petphoto`
--

CREATE TABLE `petphoto` (
  `petPhotoID` int(11) NOT NULL,
  `petID` int(11) NOT NULL,
  `filePath` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `petphoto`
--

INSERT INTO `petphoto` (`petPhotoID`, `petID`, `filePath`) VALUES
(1, 1, 'pet_1_1773396277_0.jpg'),
(2, 1, 'pet_1_1773396277_1.jpg'),
(3, 2, 'pet_2_1773396577_0.jpg'),
(4, 2, 'pet_2_1773396577_1.png'),
(5, 4, 'pet_4_1773396623_0.jpg'),
(6, 5, 'pet_5_1773396653_0.jpg'),
(7, 6, 'pet_6_1773396698_0.jpg'),
(8, 7, 'pet_7_1773396727_0.jpg'),
(9, 8, 'pet_8_1773396756_0.jpg'),
(10, 10, 'pet_10_1773396826_0.jpg'),
(11, 3, 'pet_3_1773396912_0.jpg'),
(12, 9, 'pet_9_1773396938_0.jpg'),
(13, 20, 'pet_20_1773397142_0.jpg'),
(14, 19, 'pet_19_1773397185_0.jpg'),
(15, 18, 'pet_18_1773397207_0.jpg'),
(16, 17, 'pet_17_1773397247_0.jpg'),
(17, 16, 'pet_16_1773397268_0.jpg'),
(18, 15, 'pet_15_1773397308_0.jpg'),
(19, 14, 'pet_14_1773397333_0.jpg'),
(20, 13, 'pet_13_1773397365_0.jpg'),
(21, 12, 'pet_12_1773397395_0.jpg'),
(22, 11, 'pet_11_1773397440_0.jpg'),
(23, 30, 'pet_30_1773397601_0.jpg'),
(24, 29, 'pet_29_1773397670_0.jpg'),
(25, 28, 'pet_28_1773397689_0.jpg'),
(26, 27, 'pet_27_1773397707_0.jpg'),
(27, 26, 'pet_26_1773397725_0.jpg'),
(28, 25, 'pet_25_1773397744_0.jpg'),
(29, 24, 'pet_24_1773397764_0.jpg'),
(30, 23, 'pet_23_1773397788_0.jpg'),
(31, 22, 'pet_22_1773397819_0.jpg'),
(32, 21, 'pet_21_1773397844_0.jpg'),
(33, 40, 'pet_40_1773397926_0.jpeg'),
(34, 39, 'pet_39_1773397971_0.jpg'),
(35, 38, 'pet_38_1773397992_0.jpg'),
(36, 37, 'pet_37_1773398010_0.jpg'),
(37, 36, 'pet_36_1773398031_0.jpeg'),
(38, 35, 'pet_35_1773398051_0.jpg'),
(39, 33, 'pet_33_1773398066_0.jpg'),
(40, 32, 'pet_32_1773398085_0.jpg'),
(41, 31, 'pet_31_1773398120_0.jpg'),
(42, 34, 'pet_34_1773398183_0.jpg'),
(43, 50, 'pet_50_1773398227_0.jpg'),
(44, 49, 'pet_49_1773398259_0.jpg'),
(45, 48, 'pet_48_1773398279_0.jpg'),
(46, 47, 'pet_47_1773398337_0.jpg'),
(47, 46, 'pet_46_1773398355_0.jpg'),
(48, 45, 'pet_45_1773398373_0.jpg'),
(49, 44, 'pet_44_1773398397_0.jpg'),
(50, 43, 'pet_43_1773398413_0.jpg'),
(51, 42, 'pet_42_1773398433_0.jpg'),
(52, 41, 'pet_41_1773398486_0.jpg'),
(53, 51, 'pet_51_1776244716_0.png'),
(54, 51, 'pet_51_1776244716_1.png');

-- --------------------------------------------------------

--
-- Table structure for table `preferences`
--

CREATE TABLE `preferences` (
  `preferencesID` int(11) NOT NULL,
  `adopterID` int(11) NOT NULL,
  `housingType` varchar(50) NOT NULL,
  `experienceLevel` varchar(50) NOT NULL,
  `petSizePreferences` varchar(50) NOT NULL,
  `hasChildren` tinyint(1) NOT NULL,
  `hasOtherPet` tinyint(1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `preferences`
--

INSERT INTO `preferences` (`preferencesID`, `adopterID`, `housingType`, `experienceLevel`, `petSizePreferences`, `hasChildren`, `hasOtherPet`) VALUES
(1, 1, 'Condo', 'Beginner', 'Small', 0, 0),
(2, 2, 'Apartment', 'Beginner', 'Small', 0, 0),
(3, 3, 'Apartment', 'Beginner', 'Medium', 0, 1);

-- --------------------------------------------------------

--
-- Table structure for table `shelter`
--

CREATE TABLE `shelter` (
  `shelterID` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `address` varchar(255) NOT NULL,
  `contact` varchar(20) NOT NULL,
  `operatingTime` varchar(50) NOT NULL,
  `status` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `shelter`
--

INSERT INTO `shelter` (`shelterID`, `name`, `address`, `contact`, `operatingTime`, `status`) VALUES
(1, 'Happy Paws Sanctuary', '123 Jalan Ampang, Kuala Lumpur', '013-21445566', '9:00 AM - 6:00 PM', 'Active'),
(2, 'Second Chance Animal Center', '45 Lorong Gurney, Penang', '014-22889900', '10:00 AM - 5:00 PM', 'Active'),
(3, 'Whisker Rescue Home', '88 Jalan Gaya, Kota Kinabalu', '018-4433222', '9:00 AM - 4:00 PM', 'Active'),
(4, 'The Barking Lot', '12 Business Park, Petaling Jaya', '013-77881122', '8:00 AM - 8:00 PM', 'Active'),
(5, 'Old Souls Senior Dog Haven', 'Sec 17, Shah Alam, Selangor', '012-3344556', '8:00 AM - 8:00 PM', 'Active'),
(6, 'testing', 'malaysia', '012-3676765', '9AM - 6PM', 'Active');

-- --------------------------------------------------------

--
-- Table structure for table `staff`
--

CREATE TABLE `staff` (
  `staffID` int(11) NOT NULL,
  `userID` int(11) NOT NULL,
  `shelterID` int(11) NOT NULL,
  `position` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `staff`
--

INSERT INTO `staff` (`staffID`, `userID`, `shelterID`, `position`) VALUES
(1, 2, 1, 'Manager'),
(2, 3, 2, 'Manager'),
(3, 4, 3, 'Manager'),
(4, 5, 4, 'Manager'),
(5, 6, 5, 'Manager'),
(6, 7, 1, 'Staff'),
(7, 8, 1, 'Staff'),
(8, 9, 1, 'Staff'),
(9, 10, 1, 'Staff'),
(30, 15, 2, 'Staff'),
(31, 16, 2, 'Staff'),
(34, 17, 2, 'Staff'),
(35, 18, 2, 'Staff'),
(36, 19, 3, 'Staff'),
(37, 20, 3, 'Staff'),
(38, 21, 3, 'Staff'),
(39, 22, 3, 'Staff'),
(43, 23, 4, 'Staff'),
(44, 24, 4, 'Staff'),
(45, 25, 4, 'Staff'),
(46, 26, 4, 'Staff'),
(47, 27, 5, 'Staff'),
(48, 28, 5, 'Staff'),
(49, 30, 5, 'Staff'),
(50, 29, 5, 'Staff'),
(52, 34, 1, 'Staff');

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `userID` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(50) NOT NULL,
  `contact` varchar(20) NOT NULL,
  `status` varchar(20) NOT NULL,
  `reset_token` varchar(64) DEFAULT NULL,
  `reset_token_expire` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`userID`, `name`, `email`, `password`, `role`, `contact`, `status`, `reset_token`, `reset_token_expire`) VALUES
(1, 'SuperAdmin', 'superadmin@gmail.com', '$2y$10$vWY.SBU5amNbhrFyGXAaLOP5k.Q1iXTeelRuGg/XUMEhQfbdl3WAO', 'superadmin', '012-12121221', 'active', NULL, NULL),
(2, 'Sarah Tan', 'sarah@happypaws.com', '$2y$10$FnSIrJeTAMZGlAcEJlnYF.wbuo.3Eb.cwJPg3bFnPMLsuZsDcBMMm', 'shelteradmin', '012-4455667', 'Active', NULL, NULL),
(3, 'Marcus Wong', 'marcus@secondchance.com', '$2y$10$vhasbEVdJhY1jLO0N6BmyuLfVk2pzjqM0yAe7jegxyS1BPpoxlhAm', 'shelteradmin', '016-7788990', 'Active', NULL, NULL),
(4, 'Elena Gilbert', 'elena@whisker.com', '$2y$10$olVhKD5Li45DKeeykgu44etDsP0XjyUbSiWKShGB2QfeBesgGYpn.', 'shelteradmin', '011-2233445', 'Active', NULL, NULL),
(5, 'David Lau', 'david@barkinglot.com', '$2y$10$dwqguTkdSO9Y/OgRGqWLUuzzwbD/5tdOkHDfSx5bDvbs9s1.fyp06', 'shelteradmin', '017-5566778', 'Active', NULL, NULL),
(6, 'Aisha Rahman', 'aisha@oldsouls.com', '$2y$10$H/Wai/nPQDIwcDMW6H9CYez.dujZO51UcSpaGxwWKPWL.GoLW4sOm', 'shelteradmin', '019-8877665', 'Active', NULL, NULL),
(7, 'Kevin Lim', 'kevin@happypaws.com', '$2y$10$qrnjjzytZCiuFCQaUKaNTOS.k0KqiFZ64tZ6GKA02coArFEdyiVc2', 'shelterstaff', '012-1111111', 'Active', NULL, NULL),
(8, 'Siti Aminah', 'siti@happypaws.com', '$2y$10$OWg.och5e3G.08JfruCgCen2CxSP047keLQBBSad3x0AGYL/35T/2', 'shelterstaff', '012-1111112', 'Active', NULL, NULL),
(9, 'Jason Roy', 'jason@happypaws.com', '$2y$10$OWg.och5e3G.08JfruCgCen2CxSP047keLQBBSad3x0AGYL/35T/2', 'shelterstaff', '012-1111113', 'Active', NULL, NULL),
(10, 'Bella Swan', 'bella@happypaws.com', '$2y$10$OWg.och5e3G.08JfruCgCen2CxSP047keLQBBSad3x0AGYL/35T/2', 'shelterstaff', '012-1111114', 'Active', NULL, NULL),
(15, 'Liam Neeson', 'liam@secondchance.com', '$2y$10$OWg.och5e3G.08JfruCgCen2CxSP047keLQBBSad3x0AGYL/35T/2', 'shelterstaff', '012-2222221', 'Active', NULL, NULL),
(16, 'Emma Watson', 'emma@secondchance.com', '$2y$10$OWg.och5e3G.08JfruCgCen2CxSP047keLQBBSad3x0AGYL/35T/2', 'shelterstaff', '012-2222222', 'Active', NULL, NULL),
(17, 'Noah Centineo', 'noah@secondchance.com', '$2y$10$OWg.och5e3G.08JfruCgCen2CxSP047keLQBBSad3x0AGYL/35T/2', 'shelterstaff', '012-2222223', 'Active', NULL, NULL),
(18, 'Olivia Rodrigo', 'olivia@secondchance.com', '$2y$10$OWg.och5e3G.08JfruCgCen2CxSP047keLQBBSad3x0AGYL/35T/2', 'shelterstaff', '012-2222224', 'Active', NULL, NULL),
(19, 'Peter Parker', 'peter@whisker.com', '$2y$10$OWg.och5e3G.08JfruCgCen2CxSP047keLQBBSad3x0AGYL/35T/2', 'shelterstaff', '012-3333331', 'Active', NULL, NULL),
(20, 'Mary Jane', 'mj@whisker.com', '$2y$10$OWg.och5e3G.08JfruCgCen2CxSP047keLQBBSad3x0AGYL/35T/2', 'shelterstaff', '012-3333332', 'Active', NULL, NULL),
(21, 'Harry Osborn', 'harry@whisker.com', '$2y$10$OWg.och5e3G.08JfruCgCen2CxSP047keLQBBSad3x0AGYL/35T/2', 'shelterstaff', '012-3333333', 'Active', NULL, NULL),
(22, 'Gwen Stacy', 'gwen@whisker.com', '$2y$10$OWg.och5e3G.08JfruCgCen2CxSP047keLQBBSad3x0AGYL/35T/2', 'shelterstaff', '012-3333334', 'Active', NULL, NULL),
(23, 'Bruce Wayne', 'bruce@barkinglot.com', '$2y$10$OWg.och5e3G.08JfruCgCen2CxSP047keLQBBSad3x0AGYL/35T/2', 'shelterstaff', '012-4444441', 'Active', NULL, NULL),
(24, 'Clark Kent', 'clark@barkinglot.com', '$2y$10$OWg.och5e3G.08JfruCgCen2CxSP047keLQBBSad3x0AGYL/35T/2', 'shelterstaff', '012-4444442', 'Active', NULL, NULL),
(25, 'Diana Prince', 'diana@barkinglot.com', '$2y$10$OWg.och5e3G.08JfruCgCen2CxSP047keLQBBSad3x0AGYL/35T/2', 'shelterstaff', '012-4444443', 'Active', NULL, NULL),
(26, 'Barry Allen', 'barry@barkinglot.com', '$2y$10$OWg.och5e3G.08JfruCgCen2CxSP047keLQBBSad3x0AGYL/35T/2', 'shelterstaff', '012-4444444', 'Active', NULL, NULL),
(27, 'Tony Stark', 'tony@oldsouls.com', '$2y$10$OWg.och5e3G.08JfruCgCen2CxSP047keLQBBSad3x0AGYL/35T/2', 'shelterstaff', '012-5555551', 'Active', NULL, NULL),
(28, 'Steve Rogers', 'steve@oldsouls.com', '$2y$10$OWg.och5e3G.08JfruCgCen2CxSP047keLQBBSad3x0AGYL/35T/2', 'shelterstaff', '012-5555552', 'Active', NULL, NULL),
(29, 'Natasha Romanoff', 'natasha@oldsouls.com', '$2y$10$OWg.och5e3G.08JfruCgCen2CxSP047keLQBBSad3x0AGYL/35T/2', 'shelterstaff', '012-5555553', 'Active', NULL, NULL),
(30, 'Wanda Maximoff', 'wanda@oldsouls.com', '$2y$10$OWg.och5e3G.08JfruCgCen2CxSP047keLQBBSad3x0AGYL/35T/2', 'shelterstaff', '012-5555554', 'Active', NULL, NULL),
(31, 'Chua Yi Qian', 'chuayiqian04@gmail.com', '$2y$10$Y7aLvo.3e2S4Zh4gz/fMrOqRLq.V2MCuANBwEfwhahpUrPQOWN47C', 'Adopter', '012-5676678', 'Active', NULL, NULL),
(32, 'Qian', 'chuayiqian@gmail.com', '$2y$10$bOddIgAbe6kOOrDOjhMYYO4iB7lYR0o51hpuRnj1EfhPIg3NnMmvu', 'Adopter', '012-3456789', 'Active', '960b48aae65a3bcc7f8c582e973996950638a557134c4022fb19449fe8ac6519', '2026-03-31 18:47:49'),
(34, 'qwe', 'qwe@gmail.com', '$2y$10$1OPvVfqd7dGQuDHGz1WtGOvTJm9Q34yk/0yzP9vDgJO83JP/8e9yO', 'shelterstaff', '012-3676765', 'Active', NULL, NULL),
(35, 'Chua', 'chuayiqian2004@gmail.com', '$2y$10$sMQzoerSWqhWwSb0qTbVf.EcWoe6xqj0k.mlIFqHoXspR39EaetLu', 'Adopter', '012-3456789', 'Active', NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `adopter`
--
ALTER TABLE `adopter`
  ADD PRIMARY KEY (`adopterID`),
  ADD KEY `adopter_user` (`userID`);

--
-- Indexes for table `adoptionrequest`
--
ALTER TABLE `adoptionrequest`
  ADD PRIMARY KEY (`adoptionRequestID`),
  ADD KEY `adoptionrequest_adopter` (`adopterID`),
  ADD KEY `adoptionrequest_pet` (`petID`),
  ADD KEY `adoptionrequest_staff` (`staffID`);

--
-- Indexes for table `appointment`
--
ALTER TABLE `appointment`
  ADD PRIMARY KEY (`appointmentID`),
  ADD KEY `appointment_adoptionrequest` (`adoptionRequestID`),
  ADD KEY `appointment_adopter` (`adopterID`),
  ADD KEY `appointment_staff` (`staffID`);

--
-- Indexes for table `feedback`
--
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`feedbackID`),
  ADD KEY `feedback_adoptionrequest` (`adoptionRequestID`);

--
-- Indexes for table `notification`
--
ALTER TABLE `notification`
  ADD PRIMARY KEY (`notificationID`),
  ADD KEY `notification_user` (`userID`);

--
-- Indexes for table `pet`
--
ALTER TABLE `pet`
  ADD PRIMARY KEY (`petID`),
  ADD KEY `pet_shelter` (`shelterID`);

--
-- Indexes for table `petphoto`
--
ALTER TABLE `petphoto`
  ADD PRIMARY KEY (`petPhotoID`),
  ADD KEY `petphoto_pet` (`petID`);

--
-- Indexes for table `preferences`
--
ALTER TABLE `preferences`
  ADD PRIMARY KEY (`preferencesID`),
  ADD KEY `adopter_preferences` (`adopterID`);

--
-- Indexes for table `shelter`
--
ALTER TABLE `shelter`
  ADD PRIMARY KEY (`shelterID`);

--
-- Indexes for table `staff`
--
ALTER TABLE `staff`
  ADD PRIMARY KEY (`staffID`),
  ADD KEY `staff_shelter` (`shelterID`),
  ADD KEY `staff_user` (`userID`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`userID`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `adopter`
--
ALTER TABLE `adopter`
  MODIFY `adopterID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `adoptionrequest`
--
ALTER TABLE `adoptionrequest`
  MODIFY `adoptionRequestID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `appointment`
--
ALTER TABLE `appointment`
  MODIFY `appointmentID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `feedback`
--
ALTER TABLE `feedback`
  MODIFY `feedbackID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `notification`
--
ALTER TABLE `notification`
  MODIFY `notificationID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `pet`
--
ALTER TABLE `pet`
  MODIFY `petID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=52;

--
-- AUTO_INCREMENT for table `petphoto`
--
ALTER TABLE `petphoto`
  MODIFY `petPhotoID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=55;

--
-- AUTO_INCREMENT for table `preferences`
--
ALTER TABLE `preferences`
  MODIFY `preferencesID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `shelter`
--
ALTER TABLE `shelter`
  MODIFY `shelterID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `staff`
--
ALTER TABLE `staff`
  MODIFY `staffID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=53;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `userID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `adopter`
--
ALTER TABLE `adopter`
  ADD CONSTRAINT `adopter_user` FOREIGN KEY (`userID`) REFERENCES `user` (`userID`);

--
-- Constraints for table `adoptionrequest`
--
ALTER TABLE `adoptionrequest`
  ADD CONSTRAINT `adoptionrequest_adopter` FOREIGN KEY (`adopterID`) REFERENCES `adopter` (`adopterID`),
  ADD CONSTRAINT `adoptionrequest_pet` FOREIGN KEY (`petID`) REFERENCES `pet` (`petID`),
  ADD CONSTRAINT `adoptionrequest_staff` FOREIGN KEY (`staffID`) REFERENCES `staff` (`staffID`);

--
-- Constraints for table `appointment`
--
ALTER TABLE `appointment`
  ADD CONSTRAINT `appointment_adopter` FOREIGN KEY (`adopterID`) REFERENCES `adopter` (`adopterID`),
  ADD CONSTRAINT `appointment_adoptionrequest` FOREIGN KEY (`adoptionRequestID`) REFERENCES `adoptionrequest` (`adoptionRequestID`),
  ADD CONSTRAINT `appointment_staff` FOREIGN KEY (`staffID`) REFERENCES `staff` (`staffID`);

--
-- Constraints for table `feedback`
--
ALTER TABLE `feedback`
  ADD CONSTRAINT `feedback_adoptionrequest` FOREIGN KEY (`adoptionRequestID`) REFERENCES `adoptionrequest` (`adoptionRequestID`);

--
-- Constraints for table `notification`
--
ALTER TABLE `notification`
  ADD CONSTRAINT `notification_user` FOREIGN KEY (`userID`) REFERENCES `user` (`userID`);

--
-- Constraints for table `pet`
--
ALTER TABLE `pet`
  ADD CONSTRAINT `pet_shelter` FOREIGN KEY (`shelterID`) REFERENCES `shelter` (`shelterID`);

--
-- Constraints for table `petphoto`
--
ALTER TABLE `petphoto`
  ADD CONSTRAINT `petphoto_pet` FOREIGN KEY (`petID`) REFERENCES `pet` (`petID`);

--
-- Constraints for table `preferences`
--
ALTER TABLE `preferences`
  ADD CONSTRAINT `adopter_preferences` FOREIGN KEY (`adopterID`) REFERENCES `adopter` (`adopterID`);

--
-- Constraints for table `staff`
--
ALTER TABLE `staff`
  ADD CONSTRAINT `staff_shelter` FOREIGN KEY (`shelterID`) REFERENCES `shelter` (`shelterID`),
  ADD CONSTRAINT `staff_user` FOREIGN KEY (`userID`) REFERENCES `user` (`userID`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
