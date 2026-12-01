-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 30, 2026 at 12:12 AM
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
-- Database: `online auction system`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `log_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `action` varchar(255) NOT NULL,
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`log_id`, `user_id`, `action`, `timestamp`) VALUES
(488, 7, 'User logged in', '2026-06-23 14:35:13'),
(489, 7, 'User logged out', '2026-06-23 14:46:40'),
(490, 7, 'User logged in', '2026-06-23 15:11:01'),
(492, 7, 'User logged in', '2026-06-23 15:35:15'),
(493, 7, 'Activated user 22', '2026-06-23 15:35:31'),
(494, 7, 'User logged out', '2026-06-23 15:35:53'),
(497, 7, 'User logged in', '2026-06-23 15:36:51'),
(498, 7, 'Deleted user 22 and related data', '2026-06-23 15:36:59'),
(499, 7, 'User logged out', '2026-06-23 15:37:07'),
(500, 23, 'User registered', '2026-06-23 15:42:49'),
(502, 25, 'User registered', '2026-06-23 15:45:13'),
(503, 26, 'User registered', '2026-06-23 15:46:13'),
(504, 27, 'User registered', '2026-06-23 15:47:13'),
(506, 29, 'User registered', '2026-06-23 15:49:36'),
(508, 7, 'User logged in', '2026-06-23 15:51:00'),
(509, 7, 'Activated user 30', '2026-06-23 15:51:25'),
(510, 7, 'Activated user 29', '2026-06-23 15:51:28'),
(511, 7, 'Activated user 28', '2026-06-23 15:51:30'),
(512, 7, 'Activated user 27', '2026-06-23 15:51:34'),
(513, 7, 'Activated user 26', '2026-06-23 15:51:38'),
(514, 7, 'Activated user 25', '2026-06-23 15:51:42'),
(515, 7, 'Activated user 24', '2026-06-23 15:51:46'),
(516, 7, 'Activated user 23', '2026-06-23 15:51:49'),
(517, 7, 'User logged out', '2026-06-23 15:52:25'),
(518, 23, 'User logged in', '2026-06-23 15:53:41'),
(519, 23, 'Updated profile', '2026-06-23 15:54:31'),
(520, 23, 'Added auction item: SMALL FISH', '2026-06-23 15:57:04'),
(521, 27, 'User logged in', '2026-06-23 15:58:46'),
(522, 27, 'Placed bid of 3500 on item 19', '2026-06-23 16:04:00'),
(523, 27, 'User logged out', '2026-06-23 16:05:42'),
(524, 25, 'User logged in', '2026-06-23 16:06:42'),
(525, 25, 'Updated profile', '2026-06-23 16:07:13'),
(526, 25, 'Added auction item: TOMATOES', '2026-06-23 16:08:52'),
(527, 25, 'User logged out', '2026-06-23 16:09:12'),
(532, 7, 'User logged in', '2026-06-23 16:14:08'),
(533, 7, 'User logged out', '2026-06-23 16:14:29'),
(534, 26, 'User logged in', '2026-06-23 16:14:53'),
(535, 26, 'Updated profile', '2026-06-23 16:15:24'),
(536, 26, 'Added auction item: BICYCLE', '2026-06-23 16:16:28'),
(537, 29, 'User logged in', '2026-06-23 16:17:33'),
(538, 29, 'Placed bid of 4000 on item 19', '2026-06-23 16:18:08'),
(539, 29, 'User logged out', '2026-06-23 16:18:21'),
(540, 29, 'User logged in', '2026-06-23 16:18:54'),
(541, 29, 'Created payment transaction for item 19 amount 4000.00', '2026-06-23 23:00:33'),
(542, 29, 'User logged out', '2026-06-23 23:01:43'),
(543, 29, 'User logged in', '2026-06-23 23:09:30'),
(544, 29, 'User logged out', '2026-06-23 23:09:46'),
(545, 29, 'User logged in', '2026-06-23 23:10:40'),
(546, 29, 'User logged out', '2026-06-23 23:10:48'),
(547, 29, 'User logged in', '2026-06-23 23:11:16'),
(548, 29, 'User logged out', '2026-06-23 23:11:44'),
(549, 7, 'User logged in', '2026-06-23 23:12:37'),
(550, 7, 'User logged out', '2026-06-23 23:48:03'),
(551, 29, 'User logged in', '2026-06-24 00:13:57'),
(552, 7, 'Failed login attempt', '2026-06-24 00:17:25'),
(553, 7, 'User logged in', '2026-06-24 00:17:32'),
(554, 7, 'User logged out', '2026-06-24 00:18:56'),
(555, 27, 'User logged in', '2026-06-24 00:19:14'),
(556, 27, 'User logged out', '2026-06-24 00:19:39'),
(557, 29, 'User logged in', '2026-06-24 00:19:52'),
(558, 29, 'Updated profile', '2026-06-24 01:09:15'),
(559, 29, 'Updated profile', '2026-06-24 01:09:28'),
(560, 29, 'Updated profile', '2026-06-24 01:09:36'),
(561, 29, 'Updated profile', '2026-06-24 01:09:47'),
(562, 29, 'User logged out', '2026-06-24 01:10:04'),
(563, 29, 'User logged in', '2026-06-24 01:10:15'),
(564, 7, 'User logged in', '2026-06-24 02:39:38'),
(565, 29, 'User logged in', '2026-06-24 02:40:29'),
(566, 7, 'User logged in', '2026-06-24 02:43:28'),
(567, 7, 'Closed auction 19 and created pending payment for buyer 29', '2026-06-24 02:43:57'),
(568, 7, 'Closed auction 19 and created pending payment for buyer 29', '2026-06-24 02:44:03'),
(569, 7, 'Updated auction 19 status to sold', '2026-06-24 02:44:11'),
(570, 7, 'Closed auction 19 and created pending payment for buyer 29', '2026-06-24 02:44:27'),
(571, 7, 'Closed auction 19 and created pending payment for buyer 29', '2026-06-24 02:45:02'),
(572, 7, 'Updated auction 19 status to active', '2026-06-24 02:45:12'),
(573, 7, 'Closed auction 19 and created pending payment for buyer 29', '2026-06-24 02:45:15'),
(574, 7, 'Closed auction 19 and created pending payment for buyer 29', '2026-06-24 02:45:22'),
(575, 29, 'User logged in', '2026-06-24 02:55:20'),
(576, 7, 'User logged in', '2026-06-24 02:59:08'),
(577, 29, 'Failed login attempt', '2026-06-24 03:12:27'),
(578, 29, 'User logged in', '2026-06-24 03:12:37'),
(579, 7, 'User logged in', '2026-06-24 03:14:24'),
(580, 29, 'User logged in', '2026-06-24 03:16:01'),
(581, 7, 'User logged in', '2026-06-24 03:16:20'),
(582, 7, 'Closed auction 19 and created pending payment for buyer 29', '2026-06-24 03:16:40'),
(583, 29, 'User logged in', '2026-06-24 03:17:05'),
(584, 7, 'User logged in', '2026-06-24 03:19:00'),
(585, 7, 'Closed auction 19 and created pending payment for buyer 29', '2026-06-24 03:23:58'),
(586, 7, 'Closed auction 19 and created pending payment for buyer 29', '2026-06-24 03:24:02'),
(587, 29, 'User logged in', '2026-06-24 03:24:24'),
(588, 7, 'User logged in', '2026-06-24 03:25:44'),
(589, 29, 'User logged in', '2026-06-24 03:26:15'),
(590, 7, 'User logged in', '2026-06-24 03:40:38'),
(591, 7, 'Closed auction 19 and created pending payment for buyer 29', '2026-06-24 03:40:49'),
(592, 7, 'Closed auction 19 and created pending payment for buyer 29', '2026-06-24 03:40:55'),
(593, 29, 'User logged in', '2026-06-24 03:41:36'),
(594, 7, 'User logged in', '2026-06-24 03:44:28'),
(595, 29, 'User logged in', '2026-06-24 03:45:51'),
(596, 29, 'User logged out', '2026-06-24 03:51:35'),
(597, 23, 'User logged in', '2026-06-24 03:51:51'),
(598, 23, 'Edited item: SMALL FISH (ID 19)', '2026-06-24 03:52:36'),
(599, 23, 'User logged out', '2026-06-24 03:54:43'),
(600, 29, 'User logged in', '2026-06-24 03:54:54'),
(601, 29, 'User logged out', '2026-06-24 04:10:46'),
(602, 23, 'User logged in', '2026-06-24 04:10:56'),
(603, 23, 'User logged out', '2026-06-24 04:15:15'),
(604, 27, 'User logged in', '2026-06-24 04:15:28'),
(605, 29, 'User logged in', '2026-06-24 05:33:44'),
(606, 23, 'User logged in', '2026-06-24 05:34:27'),
(607, 23, 'User logged in', '2026-06-24 05:36:31'),
(608, 29, 'Failed login attempt', '2026-06-24 05:37:36'),
(609, 29, 'User logged in', '2026-06-24 05:37:47'),
(610, 23, 'User logged in', '2026-06-24 05:41:40'),
(611, 29, 'User logged in', '2026-06-24 05:49:44'),
(612, 29, 'User logged out', '2026-06-24 06:26:07'),
(613, 29, 'User logged in', '2026-06-24 07:56:08'),
(614, 29, 'User logged out', '2026-06-24 08:06:28'),
(615, 23, 'User logged in', '2026-06-24 08:06:38'),
(616, 23, 'User logged out', '2026-06-24 08:12:12'),
(620, 23, 'User logged in', '2026-06-24 08:16:38'),
(621, 23, 'Added auction item: HOUSE', '2026-06-24 08:18:28'),
(622, 23, 'User logged out', '2026-06-24 08:19:05'),
(623, 26, 'User logged in', '2026-06-24 08:19:17'),
(624, 26, 'Added auction item: CAR', '2026-06-24 08:20:42'),
(625, 26, 'User logged out', '2026-06-24 08:22:09'),
(626, 25, 'User logged in', '2026-06-24 08:22:27'),
(627, 25, 'Added auction item: MOTOCYCLE', '2026-06-24 08:24:15'),
(628, 25, 'User logged out', '2026-06-24 08:24:37'),
(632, 27, 'User logged in', '2026-06-24 08:28:05'),
(633, 27, 'Placed bid of 12500000 on item 24', '2026-06-24 08:29:24'),
(634, 27, 'User logged out', '2026-06-24 08:30:50'),
(635, 23, 'User logged in', '2026-06-24 08:30:58'),
(636, 29, 'User logged in', '2026-06-24 15:31:01'),
(637, 27, 'User logged in', '2026-06-24 15:31:29'),
(638, 27, 'User logged out', '2026-06-24 15:31:51'),
(643, 27, 'Created payment transaction for item 24 amount 12500000.00', '2026-06-25 01:19:15'),
(644, 31, 'User registered', '2026-06-25 01:21:55'),
(645, 7, 'User logged in', '2026-06-25 01:22:14'),
(646, 7, 'Activated user 31', '2026-06-25 01:22:37'),
(647, 7, 'Updated user 31 details', '2026-06-25 01:23:08'),
(648, 7, 'User logged out', '2026-06-25 01:23:18'),
(649, 31, 'User logged in', '2026-06-25 01:23:30'),
(650, 31, 'Updated profile', '2026-06-25 01:23:55'),
(651, 31, 'Updated profile', '2026-06-25 01:24:06'),
(652, 31, 'Updated profile', '2026-06-25 01:24:22'),
(653, 31, 'User logged out', '2026-06-25 01:24:37'),
(654, 7, 'User logged in', '2026-06-25 01:25:52'),
(655, 7, 'User logged out', '2026-06-25 01:26:20'),
(656, 27, 'User logged in', '2026-06-25 01:26:29'),
(657, 27, 'User logged out', '2026-06-25 01:32:20'),
(658, 7, 'User logged in', '2026-06-25 01:32:27'),
(659, 7, 'User logged out', '2026-06-25 01:33:06'),
(660, 27, 'User logged in', '2026-06-25 01:33:17'),
(661, 27, 'Updated profile', '2026-06-25 01:38:53'),
(662, 27, 'User logged out', '2026-06-25 01:39:17'),
(663, 7, 'User logged in', '2026-06-25 01:39:25'),
(664, 7, 'User logged out', '2026-06-25 02:04:10'),
(665, 23, 'User logged in', '2026-06-25 08:24:08'),
(666, 23, 'Added auction item: BIKE', '2026-06-25 08:27:27'),
(667, 23, 'User logged out', '2026-06-25 08:27:32'),
(668, 26, 'User logged in', '2026-06-25 08:27:48'),
(669, 26, 'Added auction item: SHOES', '2026-06-25 08:29:06'),
(670, 26, 'User logged out', '2026-06-25 08:33:34'),
(671, 25, 'User logged in', '2026-06-25 08:33:52'),
(672, 25, 'Added auction item: T- SHIRT', '2026-06-25 08:35:59'),
(673, 25, 'User logged out', '2026-06-25 08:38:56'),
(674, 29, 'User logged in', '2026-06-25 08:39:41'),
(675, 29, 'User logged out', '2026-06-25 08:43:23'),
(676, 7, 'User logged in', '2026-06-25 08:43:53'),
(677, 27, 'User logged in', '2026-06-25 08:44:43'),
(678, 27, 'Placed bid of 36000 on item 28', '2026-06-25 08:45:40'),
(679, 27, 'User logged out', '2026-06-25 08:46:02'),
(680, 29, 'User logged in', '2026-06-25 08:46:10'),
(681, 29, 'User logged out', '2026-06-25 08:46:50'),
(682, 7, 'Failed login attempt', '2026-06-25 08:47:08'),
(683, 7, 'User logged in', '2026-06-25 08:47:18'),
(684, 7, 'User logged out', '2026-06-25 08:47:59'),
(685, 27, 'User logged in', '2026-06-25 08:48:07'),
(686, 7, 'User logged in', '2026-06-25 08:49:35'),
(687, 27, 'User logged in', '2026-06-25 08:50:04'),
(688, 27, 'User logged out', '2026-06-25 08:50:51'),
(689, 7, 'User logged in', '2026-06-25 08:51:21'),
(690, 7, 'Closed auction 28 and created pending payment for buyer 27', '2026-06-25 08:51:35'),
(691, 7, 'User logged out', '2026-06-25 08:51:55'),
(692, 27, 'User logged in', '2026-06-25 08:52:08'),
(693, 27, 'User logged in', '2026-06-25 09:02:36'),
(694, 27, 'Placed bid of 300000 on item 27', '2026-06-25 09:04:16'),
(695, 27, 'Placed bid of 350000 on item 27', '2026-06-25 09:05:15'),
(696, 27, 'Created payment transaction for item 27 amount 350000.00', '2026-06-25 16:54:16'),
(697, 29, 'User logged in', '2026-06-29 22:53:06'),
(698, 29, 'User logged out', '2026-06-29 22:53:17'),
(699, 23, 'Failed login attempt', '2026-07-02 21:31:14'),
(700, 23, 'User logged in', '2026-07-02 21:31:24'),
(701, 7, 'User logged in', '2026-07-03 05:20:46'),
(702, 7, 'User logged out', '2026-07-03 05:30:24'),
(703, 27, 'User logged in', '2026-07-03 05:30:31'),
(704, 27, 'User logged out', '2026-07-03 05:36:10'),
(705, 7, 'User logged in', '2026-07-03 05:36:43'),
(706, 7, 'User logged out', '2026-07-03 05:38:53'),
(710, 31, 'User logged in', '2026-07-03 05:42:00'),
(711, 31, 'User logged out', '2026-07-03 05:42:17'),
(712, 31, 'Password reset requested', '2026-07-03 05:42:30'),
(713, 31, 'Password reset requested', '2026-07-03 05:43:26'),
(714, 31, 'Password reset requested', '2026-07-03 05:43:43'),
(715, 7, 'User logged in', '2026-07-03 05:44:25'),
(716, 23, 'User logged in', '2026-07-04 20:52:40'),
(717, 23, 'Edited item: HOUSE (ID 24)', '2026-07-04 20:52:56'),
(718, 23, 'Edited item: BIKE (ID 27)', '2026-07-04 20:53:05'),
(719, 23, 'User logged out', '2026-07-04 20:53:31'),
(720, 7, 'User logged in', '2026-07-04 20:53:39'),
(721, 7, 'User logged out', '2026-07-04 20:54:33'),
(723, 26, 'User logged in', '2026-07-04 21:10:30'),
(724, 26, 'Edited item: SHOES (ID 28)', '2026-07-04 21:10:52'),
(725, 26, 'Added auction item: LONG TROUSER', '2026-07-04 21:13:57'),
(726, 23, 'User logged in', '2026-07-04 21:14:52'),
(730, 27, 'User logged in', '2026-07-04 21:15:51'),
(731, 27, 'Placed bid of 11000 on item 30', '2026-07-04 21:16:11'),
(732, 27, 'User logged out', '2026-07-04 21:17:11'),
(733, 29, 'User logged in', '2026-07-04 21:17:19'),
(734, 27, 'Created payment transaction for item 30 amount 11000.00', '2026-07-04 21:18:57'),
(735, 29, 'User logged out', '2026-07-04 21:19:27'),
(736, 7, 'User logged in', '2026-07-04 21:19:34'),
(737, 7, 'User logged out', '2026-07-04 21:20:09'),
(738, 27, 'User logged in', '2026-07-04 21:20:17'),
(739, 7, 'User logged in', '2026-07-04 21:23:10'),
(740, 27, 'User logged in', '2026-07-04 21:23:51'),
(741, 27, 'User logged out', '2026-07-04 21:24:13'),
(742, 23, 'User logged in', '2026-07-04 21:24:21'),
(743, 23, 'User logged out', '2026-07-04 21:24:35'),
(744, 26, 'User logged in', '2026-07-04 21:24:46'),
(745, 26, 'User logged out', '2026-07-04 21:29:44'),
(746, 27, 'User logged in', '2026-07-06 07:55:11'),
(747, 27, 'User logged out', '2026-07-06 07:57:34'),
(748, 23, 'User logged in', '2026-07-06 07:58:22'),
(749, 23, 'User logged out', '2026-07-06 08:00:54'),
(750, 27, 'User logged in', '2026-07-06 08:01:04'),
(751, 27, 'User logged out', '2026-07-06 08:01:21'),
(752, 23, 'User logged in', '2026-07-06 08:01:28'),
(753, 23, 'User logged out', '2026-07-06 08:06:41'),
(754, 27, 'User logged in', '2026-07-06 08:06:59'),
(755, 23, 'User logged in', '2026-07-06 08:13:33'),
(756, 27, 'User logged out', '2026-07-06 08:16:35'),
(757, 29, 'User logged in', '2026-07-06 08:16:45'),
(758, 29, 'User logged out', '2026-07-06 08:19:53'),
(759, 7, 'User logged in', '2026-07-06 08:20:03'),
(760, 7, 'User logged out', '2026-07-06 08:23:26'),
(761, 23, 'User logged in', '2026-07-06 08:23:47'),
(762, 23, 'User logged in', '2026-07-06 08:42:09'),
(763, 23, 'User logged out', '2026-07-06 08:42:35'),
(764, 23, 'User logged in', '2026-07-06 08:42:49'),
(765, 23, 'User logged out', '2026-07-06 08:43:30'),
(766, 27, 'User logged in', '2026-07-06 08:43:41'),
(767, 27, 'User logged out', '2026-07-06 09:12:23'),
(768, 31, 'User logged in', '2026-07-06 09:12:36'),
(769, 31, 'User logged out', '2026-07-06 09:13:17'),
(770, 27, 'User logged in', '2026-07-06 09:13:29'),
(771, 27, 'Failed login attempt', '2026-07-06 09:14:03'),
(772, 23, 'User logged in', '2026-07-06 09:14:13'),
(773, 23, 'User logged out', '2026-07-06 09:16:41'),
(774, 7, 'Failed login attempt', '2026-07-06 09:23:03'),
(775, 7, 'User logged in', '2026-07-06 09:23:12'),
(776, 7, 'User logged in', '2026-07-06 09:40:03'),
(777, 7, 'User logged in', '2026-07-06 09:53:35'),
(778, 7, 'User logged out', '2026-07-06 09:54:22'),
(779, 23, 'User logged in', '2026-07-06 09:54:52'),
(780, 23, 'Added auction item: LONG BUCKET', '2026-07-06 09:59:10'),
(781, 23, 'Edited item: LONG BUCKET (ID 31)', '2026-07-06 09:59:31'),
(782, 31, 'User logged in', '2026-07-06 10:00:18'),
(783, 31, 'Placed bid of 5000 on item 31', '2026-07-06 10:00:36'),
(784, 31, 'User logged out', '2026-07-06 10:00:47'),
(785, 29, 'User logged in', '2026-07-06 10:00:59'),
(786, 29, 'Placed bid of 5100 on item 31', '2026-07-06 10:01:30'),
(787, 29, 'User logged out', '2026-07-06 10:01:40'),
(788, 27, 'User logged in', '2026-07-06 10:01:49'),
(789, 27, 'Placed bid of 5500 on item 31', '2026-07-06 10:02:05'),
(790, 27, 'User logged out', '2026-07-06 10:02:12'),
(791, 31, 'User logged in', '2026-07-06 10:02:21'),
(792, 31, 'Placed bid of 6000 on item 31', '2026-07-06 10:02:42'),
(793, 31, 'User logged out', '2026-07-06 10:02:52'),
(794, 31, 'Created payment transaction for item 31 amount 6000.00', '2026-07-06 10:04:00'),
(795, 27, 'User logged in', '2026-07-06 10:06:22'),
(796, 31, 'User logged in', '2026-07-06 10:06:51'),
(797, 31, 'User logged in', '2026-07-06 10:07:14'),
(798, 23, 'User logged in', '2026-07-06 11:27:49'),
(799, 23, 'User logged in', '2026-07-06 11:28:07'),
(800, 23, 'User logged in', '2026-07-06 11:28:18'),
(801, 23, 'User logged in', '2026-07-06 11:29:39'),
(802, 23, 'User logged out', '2026-07-06 12:21:00'),
(803, 29, 'User logged in', '2026-07-06 12:21:18'),
(804, 29, 'User logged in', '2026-07-06 12:21:32'),
(805, 29, 'User logged in', '2026-07-06 12:22:03'),
(806, 29, 'User logged out', '2026-07-06 12:31:21'),
(807, 27, 'User logged in', '2026-07-06 12:31:30'),
(808, 27, 'User logged in', '2026-07-06 12:34:59'),
(809, 27, 'User logged in', '2026-07-06 12:39:22'),
(811, 7, 'User logged in', '2026-07-06 12:58:59'),
(812, 7, 'User logged out', '2026-07-06 13:05:43'),
(813, 31, 'User logged in', '2026-07-06 13:05:51'),
(814, 31, 'User logged out', '2026-07-07 22:18:21'),
(815, 23, 'User logged in', '2026-07-07 22:18:44'),
(816, 23, 'User logged out', '2026-07-07 22:26:38'),
(817, 31, 'User logged in', '2026-07-07 22:26:48'),
(818, 31, 'User logged out', '2026-07-07 22:31:58'),
(819, 7, 'User logged in', '2026-07-07 22:32:07'),
(820, 7, 'User logged out', '2026-07-07 22:33:53'),
(821, 23, 'User logged in', '2026-07-07 22:34:10'),
(822, 23, 'User logged out', '2026-07-07 22:38:23'),
(823, 31, 'User logged in', '2026-07-07 22:38:31'),
(824, 31, 'User logged out', '2026-07-07 22:39:33'),
(825, 23, 'User logged in', '2026-07-07 22:39:40'),
(826, 23, 'User logged out', '2026-07-07 22:40:20'),
(827, 31, 'User logged in', '2026-07-07 22:40:28'),
(828, 31, 'User logged out', '2026-07-07 22:54:27'),
(829, 23, 'User logged in', '2026-07-07 22:54:36'),
(831, 7, 'User logged in', '2026-07-09 08:21:46'),
(832, 7, 'User logged out', '2026-07-09 08:33:05'),
(833, 25, 'User logged in', '2026-07-09 08:33:25'),
(834, 25, 'Added auction item: CAKE', '2026-07-09 08:37:30'),
(835, 27, 'User logged in', '2026-07-09 08:39:06'),
(836, 27, 'Placed bid of 15000 on item 32', '2026-07-09 08:40:08'),
(837, 27, 'User logged out', '2026-07-09 08:40:40'),
(838, 29, 'User logged in', '2026-07-09 08:40:53'),
(839, 27, 'Created payment transaction for item 32 amount 15000.00', '2026-07-09 08:42:30'),
(840, 29, 'User logged out', '2026-07-09 08:56:47'),
(841, 25, 'User logged in', '2026-07-09 08:57:03'),
(842, 25, 'User logged in', '2026-07-09 08:58:07'),
(843, 25, 'User logged out', '2026-07-09 08:58:35'),
(844, 27, 'User logged in', '2026-07-09 08:58:48'),
(845, 7, 'User logged in', '2026-07-09 09:03:25'),
(846, 27, 'User logged in', '2026-07-09 09:05:29'),
(847, 27, 'User logged out', '2026-07-09 09:06:11'),
(848, 25, 'User logged in', '2026-07-09 09:07:24'),
(849, 25, 'User logged out', '2026-07-09 09:15:30'),
(850, 27, 'User logged in', '2026-07-09 09:15:38'),
(851, 25, 'User logged in', '2026-07-09 09:16:54'),
(852, 27, 'User logged in', '2026-07-09 09:18:46'),
(853, 7, 'User logged in', '2026-07-10 06:40:06'),
(854, 23, 'User logged in', '2026-07-10 07:46:42'),
(855, 23, 'User logged in', '2026-07-10 09:25:17'),
(856, 23, 'Added auction item: SHOES', '2026-07-10 09:27:30'),
(857, 23, 'User logged out', '2026-07-10 09:27:48'),
(858, 27, 'User logged in', '2026-07-10 09:28:39'),
(859, 27, 'Placed bid of 15000 on item 33', '2026-07-10 09:28:48'),
(860, 27, 'User logged out', '2026-07-10 09:29:00'),
(861, 29, 'User logged in', '2026-07-10 09:29:13'),
(862, 29, 'User logged out', '2026-07-10 09:29:34'),
(866, 27, 'Created payment transaction for item 33 amount 15000.00', '2026-07-10 09:30:30'),
(867, 27, 'User logged in', '2026-07-10 09:33:25'),
(868, 27, 'User logged out', '2026-07-10 09:34:14'),
(869, 23, 'User logged in', '2026-07-10 09:42:20'),
(870, 7, 'User logged in', '2026-07-10 09:50:32'),
(871, 7, 'Deleted user 35 and related data', '2026-07-10 09:50:47'),
(872, 7, 'Deleted user 34 and related data', '2026-07-10 09:50:53'),
(873, 7, 'Deleted user 30 and related data', '2026-07-10 09:51:03'),
(874, 7, 'Deleted user 28 and related data', '2026-07-10 09:51:11'),
(875, 7, 'Deleted user 24 and related data', '2026-07-10 09:51:18'),
(876, 7, 'Deleted user 24 and related data', '2026-07-10 09:51:38'),
(877, 7, 'Deleted user 34 and related data', '2026-07-10 09:51:43'),
(878, 7, 'Deleted user 35 and related data', '2026-07-10 09:51:46'),
(879, 23, 'User logged in', '2026-07-10 09:53:58'),
(880, 23, 'User logged out', '2026-07-10 10:01:09'),
(881, 27, 'User logged in', '2026-07-10 10:01:18'),
(882, 27, 'User logged out', '2026-07-10 10:10:37'),
(883, 23, 'User logged in', '2026-07-10 10:10:45'),
(884, 23, 'Added auction item: BIKE', '2026-07-10 10:13:17'),
(885, 23, 'User logged out', '2026-07-10 10:14:20'),
(886, 36, 'User registered', '2026-07-10 10:27:17'),
(887, 7, 'User logged in', '2026-07-10 10:27:43'),
(888, 7, 'Activated user 36', '2026-07-10 10:27:56'),
(889, 36, 'User logged in', '2026-07-10 10:28:24'),
(890, 36, 'Placed bid of 300000 on item 34', '2026-07-10 10:29:42'),
(891, 36, 'User logged out', '2026-07-10 10:30:22'),
(892, 23, 'User logged in', '2026-07-10 10:31:51'),
(893, 23, 'Edited item: BIKE (ID 34)', '2026-07-10 10:32:33'),
(894, 23, 'User logged out', '2026-07-10 10:33:14'),
(895, 36, 'User logged in', '2026-07-10 10:33:43'),
(896, 27, 'User logged in', '2026-07-11 16:49:19'),
(897, 27, 'User logged out', '2026-07-11 22:17:52'),
(898, 23, 'User logged in', '2026-07-11 22:48:24'),
(899, 23, 'Edited item: BIKE (ID 34)', '2026-07-11 22:48:49'),
(900, 23, 'User logged out', '2026-07-11 23:00:09'),
(901, 23, 'User logged in', '2026-07-11 23:08:07'),
(902, 23, 'Edited item: BIKE (ID 34)', '2026-07-11 23:08:39'),
(903, 23, 'Edited item: SHOES (ID 33)', '2026-07-11 23:09:04'),
(904, 23, 'Edited item: LONG BUCKET (ID 31)', '2026-07-11 23:09:21'),
(905, 23, 'Edited item: BIKE (ID 27)', '2026-07-11 23:11:30'),
(906, 23, 'Edited item: HOUSE (ID 24)', '2026-07-11 23:12:09'),
(907, 23, 'Edited item: SMALL FISH (ID 19)', '2026-07-11 23:12:26'),
(908, 27, 'User logged in', '2026-07-12 00:08:34'),
(909, 27, 'User logged out', '2026-07-12 00:18:51'),
(910, 23, 'User logged in', '2026-07-12 00:19:02'),
(911, 23, 'Edited item: SMALL FISH (ID 19)', '2026-07-12 00:19:18'),
(912, 23, 'Edited item: SHOES (ID 33)', '2026-07-12 00:19:38'),
(913, 23, 'Edited item: SMALL FISH (ID 19)', '2026-07-12 00:20:54'),
(914, 23, 'Edited item: SHOES (ID 33)', '2026-07-12 00:21:11'),
(915, 7, 'User logged in', '2026-07-12 00:22:16'),
(916, 7, 'Closed auction 19 and created pending payment for buyer 29', '2026-07-12 00:22:48'),
(917, 7, 'Closed auction 33 and created pending payment for buyer 27', '2026-07-12 00:22:53'),
(918, 7, 'Closed auction 33 and created pending payment for buyer 27', '2026-07-12 00:22:58'),
(919, 7, 'Closed auction 33 and created pending payment for buyer 27', '2026-07-13 02:10:41'),
(920, 7, 'Closed auction 33 and created pending payment for buyer 27', '2026-07-13 02:48:22'),
(921, 27, 'User logged in', '2026-07-13 21:34:23'),
(922, 27, 'Placed bid of 6700 on item 31', '2026-07-13 21:34:55'),
(923, 27, 'Placed bid of 12600000 on item 24', '2026-07-14 07:15:47'),
(924, 27, 'User logged out', '2026-07-14 07:17:21'),
(925, 29, 'User logged in', '2026-07-14 07:21:16'),
(926, 29, 'User logged out', '2026-07-14 07:21:27'),
(927, 7, 'User logged in', '2026-07-14 07:21:36'),
(928, 7, 'User logged out', '2026-07-14 07:23:17'),
(929, 31, 'Failed login attempt', '2026-07-14 07:23:30'),
(930, 36, 'User logged in', '2026-07-14 07:23:40'),
(931, 27, 'Created payment transaction for item 27 amount 350000.00', '2026-07-14 22:16:00'),
(932, 36, 'User logged out', '2026-07-14 22:16:21'),
(933, 27, 'Created payment transaction for item 24 amount 12600000.00', '2026-07-14 22:17:11'),
(934, 27, 'Created payment transaction for item 31 amount 6700.00', '2026-07-14 22:19:03'),
(935, 23, 'User logged in', '2026-07-14 22:34:00'),
(936, 23, 'User logged out', '2026-07-14 22:35:14'),
(937, 23, 'User logged in', '2026-07-14 22:35:29'),
(938, 23, 'User logged in', '2026-07-14 22:35:47'),
(939, 23, 'User logged out', '2026-07-14 22:40:14'),
(940, 27, 'Failed login attempt', '2026-07-14 22:40:26'),
(941, 27, 'User logged in', '2026-07-14 22:40:43'),
(942, 27, 'User logged out', '2026-07-14 23:06:57'),
(943, 27, 'User logged in', '2026-07-14 23:08:54'),
(944, 27, 'User logged in', '2026-07-14 23:22:23'),
(945, 27, 'User logged out', '2026-07-14 23:27:16'),
(946, 23, 'User logged in', '2026-07-14 23:27:24'),
(947, 23, 'User logged out', '2026-07-14 23:29:40'),
(948, 27, 'User logged in', '2026-07-14 23:29:49'),
(949, 27, 'User logged out', '2026-07-14 23:30:35'),
(950, 23, 'User logged in', '2026-07-14 23:31:02'),
(951, 23, 'User logged out', '2026-07-14 23:33:56'),
(952, 27, 'User logged in', '2026-07-14 23:34:07'),
(953, 27, 'User logged in', '2026-07-15 07:05:25'),
(954, 27, 'User logged out', '2026-07-15 07:05:32'),
(955, 23, 'User logged in', '2026-07-15 07:05:43'),
(956, 23, 'Updated profile', '2026-07-15 07:06:50'),
(957, 23, 'User logged out', '2026-07-15 07:11:04'),
(958, 27, 'User logged in', '2026-07-15 07:11:14'),
(959, 27, 'User logged out', '2026-07-16 21:52:52'),
(960, 23, 'User logged in', '2026-07-16 21:53:06'),
(961, 23, 'User logged out', '2026-07-16 22:01:27'),
(962, 27, 'User logged in', '2026-07-16 22:01:37'),
(963, 27, 'User logged out', '2026-07-16 22:05:58'),
(964, 23, 'User logged in', '2026-07-16 22:06:08'),
(965, 23, 'User logged out', '2026-07-16 22:06:35'),
(966, 27, 'User logged in', '2026-07-16 22:06:44'),
(967, 27, 'User logged out', '2026-07-16 22:15:53'),
(968, 23, 'User logged in', '2026-07-16 22:16:06'),
(969, 23, 'User logged out', '2026-07-17 00:05:09'),
(985, 27, 'User logged out', '2026-07-17 01:03:02'),
(986, 37, 'User registered', '2026-07-17 01:27:43'),
(987, 23, 'User logged in', '2026-07-18 17:27:49'),
(988, 23, 'User logged out', '2026-07-18 17:28:34'),
(989, 27, 'Failed login attempt', '2026-07-18 17:28:42'),
(990, 27, 'User logged in', '2026-07-18 17:28:50'),
(991, 27, 'Failed login attempt', '2026-07-18 17:31:58'),
(992, 23, 'User logged in', '2026-07-22 04:22:21'),
(993, 23, 'Edited item: BIKE (ID 34)', '2026-07-22 04:23:06'),
(994, 23, 'User logged out', '2026-07-22 04:23:12'),
(995, 23, 'User logged in', '2026-07-22 04:24:44'),
(996, 23, 'User logged out', '2026-07-22 04:25:19'),
(997, 23, 'User logged in', '2026-07-22 04:26:12'),
(998, 23, 'Added auction item: BICYCLE', '2026-07-22 04:27:13'),
(999, 27, 'Placed bid of 100000 on item 36', '2026-07-22 04:29:27'),
(1000, 27, 'User logged out', '2026-07-22 04:29:56'),
(1001, 27, 'User logged in', '2026-07-22 05:12:05'),
(1002, 27, 'User logged out', '2026-07-22 05:12:15'),
(1003, 23, 'User logged out', '2026-07-22 05:12:26'),
(1004, 27, 'User logged in', '2026-07-22 05:12:37'),
(1005, 27, 'Created payment transaction for item 36 amount 100000.00', '2026-07-27 20:22:38'),
(1006, 27, 'User logged in', '2026-07-27 20:45:11'),
(1007, 23, 'User logged in', '2026-07-29 05:33:39'),
(1008, 23, 'Added auction item: HP ELITEBOOK', '2026-07-29 05:34:53'),
(1009, 27, 'User logged in', '2026-07-29 13:19:01');

-- --------------------------------------------------------

--
-- Table structure for table `bids`
--

CREATE TABLE `bids` (
  `bid_id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `buyer_id` int(11) NOT NULL,
  `bid_amount` decimal(10,2) NOT NULL,
  `bid_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bids`
--

INSERT INTO `bids` (`bid_id`, `item_id`, `buyer_id`, `bid_amount`, `bid_time`, `created_at`) VALUES
(31, 19, 27, 3500.00, '2026-06-23 16:04:00', '2026-06-23 19:04:00'),
(32, 19, 29, 4000.00, '2026-06-23 16:18:08', '2026-06-23 19:18:08'),
(34, 24, 27, 12500000.00, '2026-06-24 08:29:24', NULL),
(35, 28, 27, 36000.00, '2026-06-25 08:45:40', NULL),
(36, 27, 27, 300000.00, '2026-06-25 09:04:16', NULL),
(37, 27, 27, 350000.00, '2026-06-25 09:05:15', NULL),
(39, 30, 27, 11000.00, '2026-07-04 21:16:11', NULL),
(40, 31, 31, 5000.00, '2026-07-06 10:00:36', NULL),
(41, 31, 29, 5100.00, '2026-07-06 10:01:30', NULL),
(42, 31, 27, 5500.00, '2026-07-06 10:02:05', NULL),
(43, 31, 31, 6000.00, '2026-07-06 10:02:42', NULL),
(44, 32, 27, 15000.00, '2026-07-09 08:40:08', NULL),
(45, 33, 27, 15000.00, '2026-07-10 09:28:48', NULL),
(46, 34, 36, 300000.00, '2026-07-10 10:29:42', NULL),
(47, 31, 27, 6700.00, '2026-07-13 21:34:55', NULL),
(48, 24, 27, 12600000.00, '2026-07-14 07:15:47', NULL),
(49, 35, 27, 23456.00, '2026-07-17 00:42:44', NULL),
(50, 36, 27, 100000.00, '2026-07-22 04:29:27', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `delivery`
--

CREATE TABLE `delivery` (
  `delivery_id` int(11) NOT NULL,
  `transaction_id` int(11) NOT NULL,
  `status` enum('shipped','in_transit','delivered','cancelled') DEFAULT 'shipped',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `items`
--

CREATE TABLE `items` (
  `item_id` int(11) NOT NULL,
  `seller_id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `starting_price` decimal(10,2) NOT NULL,
  `deadline` datetime NOT NULL,
  `status` enum('active','closed') DEFAULT 'active',
  `item_image` varchar(255) DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `item_views` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `category` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `items`
--

INSERT INTO `items` (`item_id`, `seller_id`, `title`, `description`, `starting_price`, `deadline`, `status`, `item_image`, `updated_at`, `item_views`, `category`) VALUES
(19, 23, 'SMALL FISH', 'very better, +vitamin E, good appetite', 3000.00, '2026-07-14 22:57:00', '', 'uploads/items/item_23_1782230224.jpg', '2026-07-12 03:20:53', 4, NULL),
(20, 25, 'TOMATOES', 'very beauty, very sweet, GAMMA type', 15000.00, '2026-06-23 23:08:52', 'closed', 'uploads/items/item_25_1782230932.jpg', NULL, 0, NULL),
(22, 26, 'BICYCLE', 'Very long travel, zero km', 200000.00, '2026-06-24 00:16:28', 'closed', 'uploads/items/item_26_1782231388.jpg', NULL, 0, NULL),
(24, 23, 'HOUSE', 'Full facilities', 10000000.00, '2026-07-14 22:18:00', '', 'uploads/items/item_23_1782289108.jpg', '2026-07-12 02:12:09', 11, NULL),
(25, 26, 'CAR', '0 KM, stable Engine', 40000000.00, '2026-06-24 22:20:42', 'closed', 'uploads/items/item_26_1782289242.jpg', NULL, 3, NULL),
(26, 25, 'MOTOCYCLE', 'Timing chain, full body engine 4 km speed 80, gear box 3', 2500000.00, '2026-06-24 22:24:15', 'closed', 'uploads/items/item_25_1782289455.jpg', NULL, 3, NULL),
(27, 23, 'BIKE', 'NEW MODEL FROM UK, VERY FASTER', 250000.00, '2026-07-14 11:17:00', '', 'uploads/items/item_23_1782376047.jpg', '2026-07-12 02:11:30', 9, NULL),
(28, 26, 'SHOES', 'NEW BRAND, SIZE 42', 35000.00, '2026-06-25 11:19:00', 'closed', 'uploads/items/item_26_1782376146.jpg', '2026-07-05 00:10:52', 2, NULL),
(29, 25, 'T- SHIRT', 'NEW BRAND, COTTON MATERIAL, L SIZE', 15000.00, '2026-06-25 11:25:59', 'closed', 'uploads/items/item_25_1782376559.jpg', NULL, 3, NULL),
(30, 26, 'LONG TROUSER', 'cotton wool, Grade 1 Original, XL size', 10000.00, '2026-07-04 23:18:57', '', 'uploads/items/item_26_1783199637.jpg', NULL, 3, NULL),
(31, 23, 'LONG BUCKET', 'litre 5, jambo brand, very stronger', 5000.00, '2026-07-14 12:04:00', '', 'uploads/items/item_23_1783331950.jpg', '2026-07-12 02:09:21', 8, NULL),
(32, 25, 'CAKE', 'bites, icing sugar,', 15000.00, '2026-07-09 10:42:30', '', 'uploads/items/item_25_1783586250.jpg', NULL, 4, NULL),
(33, 23, 'SHOES', 'size 41\'', 15000.00, '2026-07-14 11:30:00', '', 'uploads/items/item_23_1783675650.jpg', '2026-07-12 03:21:11', 6, NULL),
(34, 23, 'BIKE', 'Very faster\r\nHard tyres', 250000.00, '2026-07-22 12:58:00', '', 'uploads/items/item_23_1783678397.jpg', '2026-07-22 07:23:05', 7, NULL),
(35, 25, 'wert', 'aserth', 23456.00, '2026-07-17 02:46:37', '', 'uploads/items/item_25_1784248897.jpg', NULL, 2, NULL),
(36, 23, 'BICYCLE', 'full magazine, Hard', 100000.00, '2026-07-22 23:07:13', '', 'uploads/items/item_23_1784694433.jpg', NULL, 3, NULL),
(37, 23, 'HP ELITEBOOK', 'QWERTYUIOP', 123456.00, '2026-07-29 07:39:53', 'closed', 'uploads/items/item_23_1785303293.jpg', NULL, 1, 'Electronics');

-- --------------------------------------------------------

--
-- Table structure for table `pickup_points`
--

CREATE TABLE `pickup_points` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(191) NOT NULL,
  `address` text DEFAULT NULL,
  `contact` varchar(100) DEFAULT NULL,
  `open_hours` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `shipments`
--

CREATE TABLE `shipments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `seller_id` bigint(20) UNSIGNED NOT NULL,
  `buyer_id` bigint(20) UNSIGNED NOT NULL,
  `pickup_address` text DEFAULT NULL,
  `delivery_address` text DEFAULT NULL,
  `carrier_name` varchar(191) DEFAULT NULL,
  `tracking_number` varchar(191) DEFAULT NULL,
  `shipping_option` varchar(50) NOT NULL DEFAULT 'seller_arranged',
  `cost` decimal(10,2) DEFAULT 0.00,
  `estimated_delivery_date` date DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'CREATED',
  `meta` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `driver_name` varchar(191) DEFAULT NULL,
  `pickup_point` varchar(255) DEFAULT NULL,
  `transport_mode` varchar(100) DEFAULT NULL,
  `route_details` text DEFAULT NULL,
  `distance_km` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `shipment_events`
--

CREATE TABLE `shipment_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `shipment_id` bigint(20) UNSIGNED NOT NULL,
  `status` varchar(30) NOT NULL,
  `note` text DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `actor_id` bigint(20) UNSIGNED DEFAULT NULL,
  `actor_type` varchar(50) DEFAULT NULL,
  `meta` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`meta`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `transaction_id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `buyer_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_status` enum('pending','successful','completed','failed') NOT NULL DEFAULT 'pending',
  `payment_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `payment_method` varchar(50) DEFAULT NULL,
  `payment_reference` varchar(100) DEFAULT NULL,
  `due_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `shipment_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`transaction_id`, `item_id`, `buyer_id`, `amount`, `payment_status`, `payment_time`, `payment_method`, `payment_reference`, `due_at`, `created_at`, `updated_at`, `shipment_id`) VALUES
(23, 19, 29, 4000.00, 'completed', '2026-06-24 03:24:55', 'M-Pesa', 'A12DDDDTG128XWZ', '2026-06-25 05:23:58', '2026-06-24 06:23:58', '2026-06-24 06:26:00', NULL),
(26, 28, 27, 36000.00, 'completed', '2026-06-25 08:49:13', 'M-Pesa', 'QWER123QW617419', '2026-06-26 11:49:13', '2026-06-25 11:48:22', '2026-07-03 08:27:58', NULL),
(29, 30, 27, 11000.00, 'completed', '2026-07-04 21:22:06', 'HaloPesa', 'P1XCVBN4871200WRZ', '2026-07-05 23:18:57', '2026-07-05 00:18:57', '2026-07-05 00:23:24', NULL),
(30, 31, 31, 6000.00, 'completed', '2026-07-06 10:26:07', 'M-Pesa', '130ZDFT652342YKU', '2026-07-07 12:04:00', '2026-07-06 13:04:00', '2026-07-06 16:05:26', 1),
(31, 32, 27, 15000.00, 'completed', '2026-07-09 09:00:52', ' CRDB Bank', 'A567UJKJKLMSCF', '2026-07-10 10:42:30', '2026-07-09 11:42:30', '2026-07-09 12:03:58', 2),
(33, 33, 27, 15000.00, 'pending', '2026-07-10 09:30:30', NULL, NULL, '2026-07-11 11:30:30', '2026-07-10 12:30:30', '2026-07-10 12:30:30', NULL),
(34, 34, 36, 300000.00, 'pending', '2026-07-10 10:37:23', '', '', NULL, '2026-07-10 13:37:23', '2026-07-10 13:37:23', NULL),
(35, 19, 29, 4000.00, 'pending', '2026-07-12 00:22:48', NULL, NULL, '2026-07-13 02:22:48', '2026-07-12 03:22:48', '2026-07-12 03:22:48', NULL),
(36, 27, 27, 350000.00, 'pending', '2026-07-14 22:16:00', NULL, NULL, '2026-07-16 00:16:00', '2026-07-15 01:16:00', '2026-07-15 01:16:00', NULL),
(37, 24, 27, 12600000.00, 'pending', '2026-07-14 22:17:11', NULL, NULL, '2026-07-16 00:17:11', '2026-07-15 01:17:11', '2026-07-15 01:17:11', NULL),
(38, 31, 27, 6700.00, 'failed', '2026-07-14 22:19:03', NULL, NULL, '2026-07-16 00:19:03', '2026-07-15 01:19:03', '2026-07-17 03:31:38', NULL),
(39, 35, 27, 23456.00, 'pending', '2026-07-17 00:46:38', NULL, NULL, '2026-07-18 02:46:38', '2026-07-17 03:46:38', '2026-07-17 03:46:38', NULL),
(40, 36, 27, 100000.00, 'pending', '2026-07-27 20:22:38', NULL, NULL, '2026-07-28 22:22:38', '2026-07-27 23:22:38', '2026-07-27 23:22:38', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('buyer','seller','admin') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `profile_picture` varchar(255) DEFAULT NULL,
  `status` enum('pending','active','suspended') NOT NULL DEFAULT 'active',
  `reset_token` varchar(255) DEFAULT NULL,
  `reset_expires` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `created_at`, `profile_picture`, `status`, `reset_token`, `reset_expires`) VALUES
(7, 'kimele', 'josephate@gmail.com', '$2y$10$eVTZ2r.kcd0V8endfcPiauCFZr9lHTsmejqGYUXyI59ixMdvLupaG', 'admin', '2026-05-22 09:55:51', 'uploads/profiles/user_7.jpg', 'active', 'd36efd779dd79d1c78437bd080278d85089169ee84a73c946879114727ec9c12', '2026-06-12 10:21:29'),
(23, 'NDARO', 'ndaromuuzaji@gmail.com', '$2y$10$TMsZgmMgE6Cfh7NsU5Hy3.h4oNzZAQBVsfJBDLQXwoENurgAzo8/O', 'seller', '2026-06-23 15:42:49', 'uploads/profiles/user_23.jpeg', 'active', NULL, NULL),
(25, 'MAJURA', 'majuramuuzaji@gmail.com', '$2y$10$8rBFTTJCCkxQNfIowL0b6uRBgTzv2BDA4KNChmS7cCkeSe5iZiGaC', 'seller', '2026-06-23 15:45:13', 'uploads/profiles/user_25.png', 'active', NULL, NULL),
(26, 'KABADUMBA', 'kabadumbamuuzaji@gmail.com', '$2y$10$DGBI6QhNgAvbNgN8DdBJe.6FoGRwcQwW3TWVxrKj5JoapLGX7jPcO', 'seller', '2026-06-23 15:46:13', 'uploads/profiles/user_26.jpeg', 'active', NULL, NULL),
(27, 'LOVE', 'lovemnunuzi@gmail.com', '$2y$10$NVRc6AxpnatpWmVMlAPdCOuE4ritzsj957HCsZGmWPUmhnSvhFNmm', 'buyer', '2026-06-23 15:47:13', 'uploads/profiles/user_27.png', 'active', NULL, NULL),
(29, 'MWEMA', 'mwemamnunuzi@gmail.com', '$2y$10$aAAsfu2cHPDx1q/EE8XIO.VzTInnYOHyBtbFAAXxpwTyeDc9QhNUa', 'buyer', '2026-06-23 15:49:36', 'uploads/profiles/user_29.png', 'active', NULL, NULL),
(31, 'KIMELE', 'josekimelemnunuzi@gmail.com', '$2y$10$nKvcX94xcbuzupM/85yNOujgi32snChhSeMOaiXE/0xiXYipIC0L6', 'buyer', '2026-06-25 01:21:55', 'uploads/profiles/user_31.jpg', 'active', 'de057e04b0c3bb934365750761c589f49f7750ba9f87ab4d352277165503a559', '2026-07-03 08:43:43'),
(36, 'jose kimele', 'josekimele@gmail.com', '$2y$10$FTOLo.H/cuB6sEBBEAnA4utpnslfekfE4lybTDycIqEVbab6I7pWu', 'buyer', '2026-07-10 10:27:17', NULL, 'active', NULL, NULL),
(37, 'qwer', 'wert@gmail.com', '$2y$10$2mlTf5EilAt6W.E1KdMVK.uJXfdz65supNi2ilRc4NCEtY.4znkgW', 'buyer', '2026-07-17 01:27:43', NULL, 'pending', NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `bids`
--
ALTER TABLE `bids`
  ADD PRIMARY KEY (`bid_id`),
  ADD KEY `item_id` (`item_id`),
  ADD KEY `buyer_id` (`buyer_id`);

--
-- Indexes for table `delivery`
--
ALTER TABLE `delivery`
  ADD PRIMARY KEY (`delivery_id`),
  ADD KEY `transaction_id` (`transaction_id`);

--
-- Indexes for table `items`
--
ALTER TABLE `items`
  ADD PRIMARY KEY (`item_id`),
  ADD KEY `seller_id` (`seller_id`);

--
-- Indexes for table `pickup_points`
--
ALTER TABLE `pickup_points`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `shipments`
--
ALTER TABLE `shipments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `buyer_id` (`buyer_id`),
  ADD KEY `seller_id` (`seller_id`),
  ADD KEY `status` (`status`);

--
-- Indexes for table `shipment_events`
--
ALTER TABLE `shipment_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `shipment_id` (`shipment_id`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`transaction_id`),
  ADD KEY `item_id` (`item_id`),
  ADD KEY `buyer_id` (`buyer_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1010;

--
-- AUTO_INCREMENT for table `bids`
--
ALTER TABLE `bids`
  MODIFY `bid_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=51;

--
-- AUTO_INCREMENT for table `delivery`
--
ALTER TABLE `delivery`
  MODIFY `delivery_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `items`
--
ALTER TABLE `items`
  MODIFY `item_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- AUTO_INCREMENT for table `pickup_points`
--
ALTER TABLE `pickup_points`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `shipments`
--
ALTER TABLE `shipments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `shipment_events`
--
ALTER TABLE `shipment_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `transaction_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `bids`
--
ALTER TABLE `bids`
  ADD CONSTRAINT `bids_ibfk_1` FOREIGN KEY (`item_id`) REFERENCES `items` (`item_id`),
  ADD CONSTRAINT `bids_ibfk_2` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `delivery`
--
ALTER TABLE `delivery`
  ADD CONSTRAINT `delivery_ibfk_1` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`transaction_id`);

--
-- Constraints for table `items`
--
ALTER TABLE `items`
  ADD CONSTRAINT `items_ibfk_1` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`item_id`) REFERENCES `items` (`item_id`),
  ADD CONSTRAINT `transactions_ibfk_2` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
