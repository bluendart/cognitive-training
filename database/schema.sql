-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1:3306
-- Généré le : mer. 29 avr. 2026 à 22:57
-- Version du serveur : 8.0.30
-- Version de PHP : 8.1.9

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `cognitive_training_db`
--

--
-- Structure de la table `users`
--

CREATE TABLE `users` (
  `id` int UNSIGNED NOT NULL,
  `last_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `first_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nickname` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('user','admin') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'user',
  `coin_balance` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `users`
--

INSERT INTO `users` (`id`, `last_name`, `first_name`, `nickname`, `email`, `password_hash`, `role`, `coin_balance`, `created_at`, `updated_at`) VALUES
(1, 'Admin', 'Admin', 'admin', 'admin@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 850, '2026-04-22 15:10:13', '2026-04-29 18:42:41'),
(2, 'Ivanov', 'Ivan', 'ivan', 'user@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 235, '2026-04-22 15:10:13', '2026-04-27 16:39:24'),


-- --------------------------------------------------------

--
-- Structure de la table `modules`
--

CREATE TABLE `modules` (
  `id` int UNSIGNED NOT NULL,
  `category_id` int UNSIGNED NOT NULL,
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `difficulty_level` enum('easy','medium','hard') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'easy',
  `sort_order` int NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `modules`
--

INSERT INTO `modules` (`id`, `category_id`, `title`, `slug`, `description`, `difficulty_level`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 'Мнемотехники', 'mnemonics', 'Базовые техники запоминания', 'easy', 1, 1, '2026-04-22 15:10:13', '2026-04-22 15:10:13'),
(2, 2, 'Концентрация', 'concentration', 'Упражнения на внимание', 'easy', 1, 1, '2026-04-22 15:10:13', '2026-04-22 15:10:13'),
(3, 3, 'Логические цепочки', 'logic', 'Развитие логического мышления', 'medium', 1, 1, '2026-04-22 15:10:13', '2026-04-22 15:10:13');

-- --------------------------------------------------------

--
-- Structure de la table `skill_categories`
--

CREATE TABLE `skill_categories` (
  `id` int UNSIGNED NOT NULL,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `sort_order` int NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `skill_categories`
--

INSERT INTO `skill_categories` (`id`, `title`, `slug`, `description`, `sort_order`, `is_active`, `created_at`) VALUES
(1, 'Память', 'memory', 'Развитие памяти с помощью мнемотехник', 1, 1, '2026-04-22 15:10:13'),
(2, 'Внимание', 'attention', 'Тренировка концентрации и устойчивости внимания', 2, 1, '2026-04-22 15:10:13'),
(3, 'Мышление и логика', 'thinking-logic', 'Логические задачи и анализ', 3, 1, '2026-04-22 15:10:13');

-- --------------------------------------------------------

--
-- Structure de la table `tasks`
--

CREATE TABLE `tasks` (
  `id` int UNSIGNED NOT NULL,
  `module_id` int UNSIGNED NOT NULL,
  `task_type_id` int UNSIGNED NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `difficulty_level` enum('easy','medium','hard') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'easy',
  `prompt` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `instruction` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `reward_coins` int UNSIGNED NOT NULL DEFAULT '0',
  `sort_order` int NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `tasks`
--

INSERT INTO `tasks` (`id`, `module_id`, `task_type_id`, `title`, `difficulty_level`, `prompt`, `instruction`, `content`, `reward_coins`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES
(3, 1, 1, 'Путешествие в поезде', 'easy', 'Запомните список слов, мысленно располагая предметы в знакомом пространстве - <i>в купе вагона поезда</i>. \r\nДля удобства приведена картинка.\r\n\r\nЭта техника работает благодаря <b>пространственному запоминанию</b>. Мы легко можем воспроизвести последовательность предметов, вспоминая, <i>в каком месте пространства они находились</i>. Эта техника обычно применяется к <b>материальным предметам</b>, но благодаря <b>абстракциям можно визуализировать и предметы нематериальные</b>: вместо души представить привидение, вместо сознания - мозг. \r\n\r\n<i>Для удобного запоминания создавайте абсурдные абстракции: если нужно запомнить слово \"вода\", представляйте не бутылку воды, а фонтан, который пробил крышу помещения. </i>\r\n\r\nМожете применять другие техники вкупе с этой: метод ассоциаций или метод историй. \r\n\r\n<i>Интересная история: согласно легенде, поэт Симонид выступал на банкете, но вышел незадолго до того, как крыша здания обрушилась. Погибшие были настолько изуродованы, что родственники не могли их опознать. Симонид, используя свою память, вспомнил, кто из гостей сидел на каком месте, и помог опознать тела.</i>', '', '{\"background_image\":\"\\/uploads\\/img_69ea34bca1d08.png\",\"max_level\":2,\"instruction_page2\":\"Вспомните последовательность слов, <b>визуализируя<\\/b> предметы в купе вагона\",\"word_bank\":[\"карандаш\",\"книга\",\"вода\",\"попкорн\",\"часы\",\"душа\",\"гитара\",\"коньки\",\"пианино\",\"провод\",\"наушники\",\"подсвечник\",\"лампа\",\"стакан\"]}', 10, 0, 1, '2026-04-23 15:03:24', '2026-04-29 17:01:13'),
(4, 1, 2, 'Божественная ассоциация', 'easy', 'Запомните слова, используя <i>абсурдные ассоциации</i>. \r\n\r\nЭта техника часто используется при запоминании иностранных слов. Например, чтобы запомнить window (окно), мы создаём созвучную ассоциацию или уже знакомый образ - windows (операционная система). \r\n\r\nИспользуйте предложенные ассоциации или придумайте свои собственные. Также можно совмещать с другими техниками - дворцом памяти или методом историй.', '', '{\"background_image\":\"\\/uploads\\/img_69f24ee5617a6.jpg\",\"max_level\":1,\"instruction_page2\":\"Вспомните значения слов, воспроизводя ассоциации\",\"word_bank\":[{\"word\":\"сентенция\",\"meaning\":\"меткое высказывание, содержащее глубокую мысль\",\"association\":\"СЕНя не ТАНЦует вокруг да около, а говорит четко и глубоко\"},{\"word\":\"экивоки\",\"meaning\":\"двусмысленные намёки\",\"association\":\"он сначала \\\"Э\\\"кает, потом \\\"ВО\\\"кает, выглядит неоднозначно\"},{\"word\":\"девиант\",\"meaning\":\"человек, который не соответствует нормам\",\"association\":\"распутная ДЕВа живёт не по правилам\"},{\"word\":\"катарсис\",\"meaning\":\"изменение сознания через сильные переживания\",\"association\":\"мой КОТ СкИС, возможно он переживает\"},{\"word\":\"атаракс\",\"meaning\":\"душевное спокойствие\",\"association\":\"А ТАРанят только беспокойные\"},{\"word\":\"депривация\",\"meaning\":\"чувство недостаточности\",\"association\":\"ДЕПРессия есть недостаток счастья\"},{\"word\":\"амок\",\"meaning\":\"внезапная буйная агрессая и потеря контроля\",\"association\":\"меня зАМКнуло, и я разозлился\"},{\"word\":\"фрустрация\",\"meaning\":\"период полного разочарования в жизни\",\"association\":\"когда жизнь теряет вкус ФРУктов\"},{\"word\":\"палинфразия\",\"meaning\":\"частое повторение определенных слов в речи\",\"association\":\"ПОЛИНа вставляет в ФРАЗу своё имя\"},{\"word\":\"антимония\",\"meaning\":\"болтовня, пустые разговоры\",\"association\":\"он антиумный, он говорит о пустом\"}]}', 10, 0, 1, '2026-04-24 12:22:35', '2026-04-29 18:33:09'),
(5, 1, 4, 'Идеальное пи', 'easy', 'Запомните порядок чисел, используя <i>таблицу образов</i>.\r\n\r\nВ основе этой техники лежит запоминание однотипной информации, используя образы. Так можно запомнить <b>колоду карт или числовую последовательность</b>.\r\n\r\nПеред Вами таблица образов, где каждое число ассоциируется с чем-то, напоминающим эту форму. Можно совмещать техники запоминания и параллельно составлять историю из этих образов, или размещать их в пространстве <i>(дворец памяти)</i>.', '', '{\"background_image\":\"\\/uploads\\/img_69f247c28f150.jpg\",\"max_level\":1,\"instruction_page2\":\"Воспроизведите число, используя образы на прошлой странице\",\"digit_images\":[{\"digit\":\"0\",\"image\":\"колесо\"},{\"digit\":\"1\",\"image\":\"свеча\"},{\"digit\":\"2\",\"image\":\"лебедь\"},{\"digit\":\"3\",\"image\":\"трезубец\"},{\"digit\":\"4\",\"image\":\"автомобиль\"},{\"digit\":\"5\",\"image\":\"пальцы руки\"},{\"digit\":\"6\",\"image\":\"игральная кость\"},{\"digit\":\"7\",\"image\":\"коса\"},{\"digit\":\"8\",\"image\":\"снеговик\"},{\"digit\":\"9\",\"image\":\"цветок\"}]}', 10, 0, 1, '2026-04-24 13:32:04', '2026-04-29 18:02:42'),
(6, 1, 3, 'История памяти', 'easy', 'Запомните слова, складывая их в <i>историю</i>.\r\n\r\nМетод истории применяется, когда нужно запомнить <b>материальные или абстрактные слова</b>. Мы их складываем в историю, благодаря чему в памяти легко воспроизвести <i>порядок следования</i>.\r\n\r\nТакже можно легко запоминать стихотворения, визуализируя в голове цельную историю.', '', '{\"background_image\":\"\\/uploads\\/img_69f24fe8b5d03.jpg\",\"max_level\":1,\"instruction_page2\":\"Воспроизведите слова, вспомнив историю.\",\"example_story\":\"Вы гуляли по траве и дошли до балкона. Внезапно с балкона полился кипяток! Вы спрятались за хлебный ларёк, и на вас начали лететь голуби. Из-за голубей стало так темно, что Вы подожгли керосиновую лампу своей зажигалкой. Один голубь оказался совой и вручил Вам книгу заклинаний, и Вы стали колдовать ложкой\",\"word_bank\":[\"Трава\",\"Балкон\",\"Кипяток\",\"Хлеб\",\"Голуби\",\"Лампа\",\"Зажигалка\",\"Сова\",\"Книга\",\"Ложка\"]}', 10, 0, 1, '2026-04-24 15:50:45', '2026-04-29 18:37:28'),
(7, 1, 5, 'Память поэтов', 'easy', 'Выучите стихотворение, используя все предыдущие техники. Далее Вам нужно будет воспроизвести его', '', '{\"max_level\":5,\"instruction_page2\":\"Вам пригодятся ранее изученные методики: метод ассоциаций, дворец памяти, метод абстракций и метод истории.\"}', 10, 0, 1, '2026-04-24 16:24:51', '2026-04-29 18:40:31'),
(8, 2, 13, 'Таблица Шульте', 'easy', 'Развивайте свою сосредоточенность, используя известную таблицу Шульте. \r\n\r\nЭта техника помогает развить скорость реакции, а также развивает периферическое зрение. Тренируется концентрация и способность к вниманию. Старайтесь улучшить результат и выполнить как можно быстрее!', '', '{\"background_image\":\"\",\"max_level\":1,\"instruction_page2\":\"Молодец! Отличный результат!\"}', 10, 0, 1, '2026-04-27 09:51:54', '2026-04-29 18:42:16'),
(9, 2, 14, 'Неверная последовательность', 'easy', 'Развивайте внимательность, находя несоответствия в двух строках. \r\n\r\nЭтот метод помогает развить внимательность и научиться сопостовлять противоречивые комбинации.', '', '{\"background_image\":\"\",\"max_level\":2,\"instruction_page2\":\"Молодец! Отличный результат!\"}', 10, 0, 1, '2026-04-27 10:10:21', '2026-04-29 18:44:08'),
(10, 2, 15, 'Тест Струпа', 'easy', 'Развивайте когнитивную гибкость с помощью теста Струпа.\r\n\r\nНажимайте на цвет, который соответствует цвету слова, не обращая внимания на само значение слова.', '', '{\"max_level\":2,\"instruction_page2\":\"Молодец! Очень внимательно!\"}', 10, 0, 1, '2026-04-27 10:10:56', '2026-04-29 18:47:07'),
(11, 3, 16, 'Следуй за числами', 'easy', 'Продолжите последовательность - научитесь находить закономерности. \r\n\r\nЭто задание позволяет научиться видеть закономерности, используя математические последовательности.', '', '{\"max_level\":1,\"instruction_page2\":\"Отлично!\",\"sequence_bank\":[{\"numbers\":[2,5,8,11],\"answer\":14},{\"numbers\":[3,6,12,24],\"answer\":48},{\"numbers\":[1,1,2,3,5],\"answer\":8},{\"numbers\":[100,97,94,91],\"answer\":88},{\"numbers\":[2,4,8,16],\"answer\":32},{\"numbers\":[1,4,9,16],\"answer\":25},{\"numbers\":[1,3,6,10,15],\"answer\":21},{\"numbers\":[0,1,1,2,3,5],\"answer\":8},{\"numbers\":[10,20,40,80],\"answer\":160},{\"numbers\":[50,45,40,35],\"answer\":30},{\"numbers\":[1,2,6,24,120],\"answer\":720},{\"numbers\":[2,3,5,7,11],\"answer\":13},{\"numbers\":[2,4,16,256],\"answer\":65536},{\"numbers\":[1,10,2,9,3,8],\"answer\":4},{\"numbers\":[81,27,9,3],\"answer\":1},{\"numbers\":[2,10,12,60,62],\"answer\":310},{\"numbers\":[5,10,20,40],\"answer\":80},{\"numbers\":[3,9,27,81],\"answer\":243},{\"numbers\":[1,2,2,4,8,32],\"answer\":256},{\"numbers\":[10,9,8,7,6],\"answer\":5}]}', 10, 0, 1, '2026-04-27 11:28:21', '2026-04-29 18:51:45'),
(12, 3, 18, 'Подобное к подобному', 'easy', 'Находите скрытые связи между понятиями. \r\n\r\nВ каждом задании дана пара слов (или чисел), связанных определённым отношением, и третье слово (или число). Ваша задача — выбрать для третьего элемента такой вариант из списка, чтобы образовалась аналогичная пара. Например, «птица : летать = рыба : ?» — правильный ответ «плавать». Нажимайте на кнопку с выбранным вариантом.', '', '{\"max_level\":2,\"instruction_page2\":\"Круто!\",\"analogy_bank\":[{\"A\":\"птица\",\"B\":\"летать\",\"C\":\"рыба\",\"correct\":\"плавать\",\"distractors\":[\"дышать\",\"есть\",\"бегать\"]},{\"A\":\"доктор\",\"B\":\"лечить\",\"C\":\"учитель\",\"correct\":\"учить\",\"distractors\":[\"строить\",\"готовить\",\"водить\"]},{\"A\":\"книга\",\"B\":\"читать\",\"C\":\"фильм\",\"correct\":\"смотреть\",\"distractors\":[\"писать\",\"рисовать\",\"петь\"]},{\"A\":\"день\",\"B\":\"солнце\",\"C\":\"ночь\",\"correct\":\"луна\",\"distractors\":[\"звезда\",\"облако\",\"ветер\"]},{\"A\":\"автомобиль\",\"B\":\"дорога\",\"C\":\"корабль\",\"correct\":\"море\",\"distractors\":[\"небо\",\"рельсы\",\"поле\"]},{\"A\":\"рука\",\"B\":\"перчатка\",\"C\":\"нога\",\"correct\":\"носок\",\"distractors\":[\"ботинок\",\"шарф\",\"шапка\"]},{\"A\":\"2\",\"B\":\"4\",\"C\":\"3\",\"correct\":\"6\",\"distractors\":[\"9\",\"5\",\"12\"]},{\"A\":\"3\",\"B\":\"9\",\"C\":\"4\",\"correct\":\"16\",\"distractors\":[\"12\",\"25\",\"8\"]},{\"A\":\"1\",\"B\":\"2\",\"C\":\"3\",\"correct\":\"6\",\"distractors\":[\"5\",\"12\",\"8\"]},{\"A\":\"A\",\"B\":\"B\",\"C\":\"C\",\"correct\":\"D\",\"distractors\":[\"E\",\"F\",\"G\"]},{\"A\":\"слово\",\"B\":\"буква\",\"C\":\"число\",\"correct\":\"цифра\",\"distractors\":[\"бит\",\"строка\",\"символ\"]},{\"A\":\"яблоко\",\"B\":\"фрукт\",\"C\":\"огурец\",\"correct\":\"овощ\",\"distractors\":[\"ягода\",\"корнеплод\",\"зелень\"]},{\"A\":\"топор\",\"B\":\"рубить\",\"C\":\"ножницы\",\"correct\":\"резать\",\"distractors\":[\"клеить\",\"шить\",\"измерять\"]},{\"A\":\"зеркало\",\"B\":\"отражение\",\"C\":\"камера\",\"correct\":\"снимок\",\"distractors\":[\"звук\",\"свет\",\"тепло\"]},{\"A\":\"певец\",\"B\":\"петь\",\"C\":\"художник\",\"correct\":\"рисовать\",\"distractors\":[\"писать\",\"читать\",\"танцевать\"]},{\"A\":\"лошадь\",\"B\":\"скакать\",\"C\":\"рыба\",\"correct\":\"плавать\",\"distractors\":[\"летать\",\"бегать\",\"ползать\"]},{\"A\":\"молоток\",\"B\":\"забивать\",\"C\":\"отвёртка\",\"correct\":\"закручивать\",\"distractors\":[\"резать\",\"сверлить\",\"пилить\"]},{\"A\":\"телефон\",\"B\":\"звонить\",\"C\":\"письмо\",\"correct\":\"отправлять\",\"distractors\":[\"читать\",\"писать\",\"получать\"]},{\"A\":\"собака\",\"B\":\"лаять\",\"C\":\"кошка\",\"correct\":\"мяукать\",\"distractors\":[\"мычать\",\"хрюкать\",\"кукарекать\"]},{\"A\":\"часы\",\"B\":\"время\",\"C\":\"термометр\",\"correct\":\"температура\",\"distractors\":[\"давление\",\"вес\",\"влажность\"]}]}', 10, 0, 1, '2026-04-27 11:38:38', '2026-04-29 18:55:14'),
(13, 3, 20, 'Синтез идей', 'easy', 'Научитесь анализировать комбинации утверждений, находя противоречия. \r\n\r\nВ каждом задании вам будет показано утверждение, состоящее из нескольких предложений. Прочитайте его и решите, следует ли итоговый вывод из исходных посылок с точки зрения логики. Выберите вариант «Истина» или «Ложь». Не опирайтесь на жизненный опыт — только на логическую корректность рассуждения.', '', '{\"max_level\":2,\"instruction_page2\":\"Так держать!\",\"task_bank\":[{\"statement\":\"Все кошки — животные. Некоторые животные — собаки. Значит, некоторые кошки — собаки.\",\"answer\":false},{\"statement\":\"Если идёт дождь, то тротуар мокрый. Тротуар мокрый. Значит, идёт дождь.\",\"answer\":false},{\"statement\":\"Все люди смертны. Сократ — человек. Следовательно, Сократ смертен.\",\"answer\":true},{\"statement\":\"Некоторые птицы не умеют летать. Пингвин — птица. Значит, пингвин не умеет летать.\",\"answer\":true},{\"statement\":\"Если число делится на 4, то оно делится на 2. 10 делится на 2. Значит, 10 делится на 4.\",\"answer\":false},{\"statement\":\"Все треугольники имеют три стороны. Эта фигура — треугольник. Следовательно, у неё три стороны.\",\"answer\":true},{\"statement\":\"Все яблоки — фрукты. Некоторые фрукты — зелёные. Значит, некоторые яблоки — зелёные.\",\"answer\":false},{\"statement\":\"Если вода нагревается, она испаряется. Вода испарилась. Значит, её нагревали.\",\"answer\":false},{\"statement\":\"Каждый квадрат — прямоугольник. Каждый прямоугольник — четырёхугольник. Значит, каждый квадрат — четырёхугольник.\",\"answer\":true},{\"statement\":\"Ни один ребёнок не любит горькое. Некоторые взрослые любят горькое. Значит, некоторые взрослые — не дети.\",\"answer\":true},{\"statement\":\"Все металлы проводят ток. Медь — металл. Следовательно, медь проводит ток.\",\"answer\":true},{\"statement\":\"Если растение поливать, оно растёт. Оно не растёт. Значит, его не поливали.\",\"answer\":false},{\"statement\":\"Все студенты сдали экзамен. Петя — студент. Значит, Петя сдал экзамен.\",\"answer\":true},{\"statement\":\"Некоторые врачи — хирурги. Все хирурги — врачи. Значит, некоторые врачи — хирурги и все хирурги — врачи.\",\"answer\":true},{\"statement\":\"Если нажать на выключатель, свет загорится. Свет не горит. Значит, на выключатель не нажимали.\",\"answer\":false},{\"statement\":\"Все млекопитающие — теплокровные. Кит — млекопитающее. Следовательно, кит теплокровный.\",\"answer\":true},{\"statement\":\"Некоторые книги — скучные. Эта книга скучная. Значит, она принадлежит множеству некоторых книг.\",\"answer\":false},{\"statement\":\"Если смешать синий и жёлтый, получится зелёный. Получился зелёный. Значит, смешали синий и жёлтый.\",\"answer\":false},{\"statement\":\"Все программисты знают математику. Мария — программист. Следовательно, Мария знает математику.\",\"answer\":true},{\"statement\":\"Ни один фрукт не бывает квадратным. Арбуз — фрукт. Значит, арбуз не квадратный.\",\"answer\":true},{\"statement\":\"Если бы я был миллионером, я бы купил остров. Я купил остров. Значит, я миллионер.\",\"answer\":false},{\"statement\":\"Все бабочки — насекомые. Все насекомые — членистоногие. Значит, все бабочки — членистоногие.\",\"answer\":true},{\"statement\":\"Некоторые рыбы живут в реках. Щука — рыба. Значит, щука живёт в реке.\",\"answer\":false},{\"statement\":\"Если тренироваться каждый день, становишься сильнее. Я стал сильнее. Значит, я тренировался каждый день.\",\"answer\":false},{\"statement\":\"Все слова состоят из букв. \\\"А\\\" — слово. Значит, \\\"А\\\" состоит из букв.\",\"answer\":true},{\"statement\":\"Если пойти под дождь без зонта, намокнешь. Я намок. Значит, я шёл под дождём без зонта.\",\"answer\":false},{\"statement\":\"Все млекопитающие дышат воздухом. Дельфин — млекопитающее. Следовательно, дельфин дышит воздухом.\",\"answer\":true},{\"statement\":\"Некоторые города — столицы. Москва — город. Значит, Москва — столица.\",\"answer\":false},{\"statement\":\"Если у животного есть крылья, оно может летать. Страус не может летать. Значит, у страуса нет крыльев.\",\"answer\":false},{\"statement\":\"Все числа, оканчивающиеся на 0, делятся на 5. 30 оканчивается на 0. Следовательно, 30 делится на 5.\",\"answer\":true}]}', 10, 0, 1, '2026-04-27 11:49:02', '2026-04-29 18:57:21'),
(16, 1, 1, 'Домашнее задание', 'easy', 'Запомните список слов, мысленно располагая предметы в знакомом пространстве - <i>в вашем доме</i>. Мысленно гуляйте по пространству и размещайте предметы. Для удобства приведена картинка.\r\n\r\nЭта техника работает благодаря <b>пространственному запоминанию</b>. Мы легко можем воспроизвести последовательность предметов, вспоминая, <i>в каком месте пространства они находились</i>. Эта техника обычно применяется к <b>материальным предметам</b>, но благодаря <b>абстракциям можно визуализировать и предметы нематериальные</b>: вместо души представить привидение, вместо сознания - мозг. \r\n\r\n<i>Для удобного запоминания создавайте абсурдные абстракции: если нужно запомнить слово \"вода\", представляйте не бутылку воды, а фонтан, который пробил крышу помещения. </i>\r\n\r\nМожете применять другие техники вкупе с этой: метод ассоциаций или метод историй. \r\n\r\n<i>Интересная история: согласно легенде, поэт Симонид выступал на банкете, но вышел незадолго до того, как крыша здания обрушилась. Погибшие были настолько изуродованы, что родственники не могли их опознать. Симонид, используя свою память, вспомнил, кто из гостей сидел на каком месте, и помог опознать тела.</i>', '', '{\"background_image\":\"\\/uploads\\/img_69f24607d3508.jpg\",\"max_level\":2,\"instruction_page2\":\"Воспроизведите по памяти, где и какой предмет в Вашем доме Вы разместили.\",\"word_bank\":[\"картинка\",\"зарядка\",\"ложка\",\"облако\",\"гора\",\"булочка\",\"клавиатура\",\"глобус\",\"огонь\",\"звезда\",\"зеркало\",\"трава\",\"коврик\",\"кипяток\",\"ларек\"]}', 10, 0, 1, '2026-04-29 17:55:19', '2026-04-29 17:55:19');

-- --------------------------------------------------------

--
-- Structure de la table `task_attempts`
--

CREATE TABLE `task_attempts` (
  `id` int UNSIGNED NOT NULL,
  `user_id` int UNSIGNED NOT NULL,
  `task_id` int UNSIGNED NOT NULL,
  `attempt_number` smallint UNSIGNED NOT NULL DEFAULT '1',
  `user_answer` longtext COLLATE utf8mb4_unicode_ci,
  `is_correct` tinyint(1) NOT NULL DEFAULT '0',
  `correct_count` smallint UNSIGNED DEFAULT '0',
  `total_count` smallint UNSIGNED DEFAULT '0',
  `earned_coins` int UNSIGNED NOT NULL DEFAULT '0',
  `started_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `difficulty` enum('easy','medium','hard') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `task_level` int UNSIGNED DEFAULT '0',
  `completion_time_seconds` int UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `task_effectiveness`
--

CREATE TABLE `task_effectiveness` (
  `task_id` int UNSIGNED NOT NULL,
  `total_attempts` int UNSIGNED NOT NULL DEFAULT '0',
  `successful_attempts` int UNSIGNED NOT NULL DEFAULT '0',
  `avg_correct_percentage` decimal(5,2) DEFAULT '0.00',
  `avg_completion_time_seconds` int UNSIGNED DEFAULT NULL,
  `last_calculated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- --------------------------------------------------------

--
-- Structure de la table `task_reviews`
--

CREATE TABLE `task_reviews` (
  `id` int UNSIGNED NOT NULL,
  `user_id` int UNSIGNED NOT NULL,
  `task_id` int UNSIGNED NOT NULL,
  `rating` tinyint UNSIGNED DEFAULT NULL,
  `review_text` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_approved` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `parent_id` int UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- --------------------------------------------------------

--
-- Structure de la table `task_types`
--

CREATE TABLE `task_types` (
  `id` int UNSIGNED NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `handler_class` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `task_types`
--

INSERT INTO `task_types` (`id`, `name`, `handler_class`, `description`, `is_active`, `created_at`) VALUES
(1, 'memory_palace', 'MemoryPalaceHandler', 'Метод локусов (дворец памяти)', 1, '2026-04-22 15:10:13'),
(2, 'paired_associations', 'PairedAssociationsHandler', 'Метод ассоциаций', 1, '2026-04-22 15:10:13'),
(3, 'story_method', 'StoryMethodHandler', 'Метод историй', 1, '2026-04-22 15:10:13'),
(4, 'abstractions', 'AbstractionsHandler', 'Запоминание чисел через образы', 1, '2026-04-22 15:10:13'),
(5, 'poem_memorization', 'PoemMemorizationHandler', 'Заучивание стихотворений по строфам', 1, '2026-04-22 15:10:13'),
(13, 'schulte_table', 'SchulteTableHandler', 'Таблица Шульте (тренировка скорости и устойчивости внимания)', 1, '2026-04-27 09:46:44'),
(14, 'spot_difference', 'SpotDifferenceHandler', 'Сравнение последовательностей (найдите несовпадающие символы)', 1, '2026-04-27 10:03:49'),
(15, 'stroop_test', 'StroopTestHandler', 'Тест Струпа (назвать цвет шрифта, игнорируя слово)', 1, '2026-04-27 10:06:22'),
(16, 'number_sequence', 'NumberSequenceHandler', 'Числовые последовательности (найдите закономерность и продолжите ряд)', 1, '2026-04-27 11:26:22'),
(18, 'analogies', 'AnalogiesHandler', 'Аналогии (A:B :: C:?)', 1, '2026-04-27 11:35:46'),
(20, 'logic_task', 'LogicTaskHandler', 'Логические задачи (истина/ложь)', 1, '2026-04-27 11:46:01');


-- --------------------------------------------------------

--
-- Structure de la table `user_activity_log`
--

CREATE TABLE `user_activity_log` (
  `id` int UNSIGNED NOT NULL,
  `user_id` int UNSIGNED NOT NULL,
  `activity_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `entity_id` int UNSIGNED DEFAULT NULL,
  `details` text COLLATE utf8mb4_unicode_ci,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Structure de la table `user_poems`
--

CREATE TABLE `user_poems` (
  `id` int UNSIGNED NOT NULL,
  `user_id` int UNSIGNED NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_stanzas` int UNSIGNED NOT NULL DEFAULT '0',
  `current_stanza` int NOT NULL DEFAULT '1',
  `stanzas_per_day` int NOT NULL DEFAULT '1',
  `last_practiced_at` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `user_task_settings`
--

CREATE TABLE `user_task_settings` (
  `user_id` int UNSIGNED NOT NULL,
  `task_id` int UNSIGNED NOT NULL,
  `custom_difficulty` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `extra_word_count` int UNSIGNED DEFAULT '0',
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `current_level` int UNSIGNED NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `modules`
--
ALTER TABLE `modules`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `category_id` (`category_id`);

--
-- Index pour la table `skill_categories`
--
ALTER TABLE `skill_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Index pour la table `tasks`
--
ALTER TABLE `tasks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `module_id` (`module_id`),
  ADD KEY `task_type_id` (`task_type_id`);

--
-- Index pour la table `task_attempts`
--
ALTER TABLE `task_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `task_id` (`task_id`);

--
-- Index pour la table `task_effectiveness`
--
ALTER TABLE `task_effectiveness`
  ADD PRIMARY KEY (`task_id`);

--
-- Index pour la table `task_reviews`
--
ALTER TABLE `task_reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `task_id` (`task_id`),
  ADD KEY `parent_id` (`parent_id`);

--
-- Index pour la table `task_types`
--
ALTER TABLE `task_types`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Index pour la table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Index pour la table `user_activity_log`
--
ALTER TABLE `user_activity_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Index pour la table `user_poems`
--
ALTER TABLE `user_poems`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Index pour la table `user_task_settings`
--
ALTER TABLE `user_task_settings`
  ADD PRIMARY KEY (`user_id`,`task_id`),
  ADD KEY `task_id` (`task_id`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `modules`
--
ALTER TABLE `modules`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `skill_categories`
--
ALTER TABLE `skill_categories`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `tasks`
--
ALTER TABLE `tasks`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT pour la table `task_attempts`
--
ALTER TABLE `task_attempts`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=128;

--
-- AUTO_INCREMENT pour la table `task_reviews`
--
ALTER TABLE `task_reviews`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT pour la table `task_types`
--
ALTER TABLE `task_types`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT pour la table `users`
--
ALTER TABLE `users`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT pour la table `user_activity_log`
--
ALTER TABLE `user_activity_log`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=203;

--
-- AUTO_INCREMENT pour la table `user_poems`
--
ALTER TABLE `user_poems`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `modules`
--
ALTER TABLE `modules`
  ADD CONSTRAINT `modules_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `skill_categories` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `tasks`
--
ALTER TABLE `tasks`
  ADD CONSTRAINT `tasks_ibfk_1` FOREIGN KEY (`module_id`) REFERENCES `modules` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `tasks_ibfk_2` FOREIGN KEY (`task_type_id`) REFERENCES `task_types` (`id`) ON DELETE RESTRICT;

--
-- Contraintes pour la table `task_attempts`
--
ALTER TABLE `task_attempts`
  ADD CONSTRAINT `task_attempts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `task_attempts_ibfk_2` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `task_effectiveness`
--
ALTER TABLE `task_effectiveness`
  ADD CONSTRAINT `task_effectiveness_ibfk_1` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `task_reviews`
--
ALTER TABLE `task_reviews`
  ADD CONSTRAINT `task_reviews_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `task_reviews_ibfk_2` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `task_reviews_ibfk_3` FOREIGN KEY (`parent_id`) REFERENCES `task_reviews` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `user_activity_log`
--
ALTER TABLE `user_activity_log`
  ADD CONSTRAINT `user_activity_log_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `user_poems`
--
ALTER TABLE `user_poems`
  ADD CONSTRAINT `user_poems_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `user_task_settings`
--
ALTER TABLE `user_task_settings`
  ADD CONSTRAINT `user_task_settings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_task_settings_ibfk_2` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
