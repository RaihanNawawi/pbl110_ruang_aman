SET NAMES utf8mb4;
START TRANSACTION;

INSERT IGNORE INTO `education_contents`
    (`id_edu_category`, `created_by`, `title`, `slug`, `content`, `thumbnail`, `status`, `published_at`)
SELECT
    `category`.`id_edu_category`,
    NULL,
    `articles`.`title`,
    `articles`.`slug`,
    `articles`.`content`,
    NULL,
    'published',
    CURRENT_TIMESTAMP
FROM (
    SELECT
        'Bentuk Kekerasan' AS `category_name`,
        'Mengenali Bentuk Kekerasan di Lingkungan Kampus' AS `title`,
        'mengenali-bentuk-kekerasan-di-kampus' AS `slug`,
        CONCAT(
            'Kekerasan dapat terjadi dalam berbagai bentuk dan tidak selalu berupa tindakan fisik. Perilaku yang merendahkan, mengancam, mengintimidasi, menyentuh tanpa persetujuan, atau mengganggu seseorang secara berulang dapat memengaruhi rasa aman dan kegiatan belajar.',
            CHAR(10), CHAR(10),
            'Di ruang digital, kekerasan dapat berupa pesan yang melecehkan, penyebaran informasi pribadi tanpa izin, ancaman, atau perundungan melalui media sosial. Dampaknya bisa berbeda bagi setiap orang. Perasaan takut, tidak nyaman, atau tertekan patut diperhatikan.',
            CHAR(10), CHAR(10),
            'Setiap orang berhak menetapkan batas pribadi. Jika suatu perilaku membuat Anda tidak nyaman, Anda berhak mencari dukungan dan menyampaikan apa yang terjadi. Tanggung jawab atas tindakan kekerasan berada pada pelaku, bukan pada orang yang mengalaminya.'
        ) AS `content`
    UNION ALL
    SELECT
        'Pencegahan',
        'Menjaga Batas Pribadi dan Mencegah Kekerasan',
        'menjaga-batas-pribadi-dan-mencegah-kekerasan',
        CONCAT(
            'Rasa aman dibangun melalui sikap saling menghormati. Mintalah persetujuan sebelum menyentuh, memotret, membagikan informasi, atau menghubungi seseorang melalui kanal pribadi. Persetujuan harus diberikan secara bebas dan dapat ditarik kapan saja.',
            CHAR(10), CHAR(10),
            'Jika melihat perilaku yang berpotensi membahayakan, utamakan keselamatan. Anda dapat mengalihkan situasi, mengajak orang yang terdampak ke tempat yang lebih aman, atau meminta bantuan pihak yang berwenang. Jangan mengambil tindakan yang meningkatkan risiko bagi diri sendiri maupun orang lain.',
            CHAR(10), CHAR(10),
            'Di ruang digital, jaga kerahasiaan data pribadi dan jangan meneruskan konten yang melecehkan. Dukungan sederhana seperti mendengarkan tanpa menghakimi dapat membantu seseorang merasa tidak sendirian.'
        )
    UNION ALL
    SELECT
        'Prosedur Pelaporan',
        'Cara Menyampaikan Laporan dengan Aman',
        'cara-menyampaikan-laporan-dengan-aman',
        CONCAT(
            'Pilih kanal pelaporan yang tersedia dan sampaikan informasi yang Anda ingat, seperti waktu, lokasi, urutan kejadian, serta pihak yang mungkin mengetahui kejadian tersebut. Anda tidak perlu menyusun cerita dengan sempurna untuk mulai meminta bantuan.',
            CHAR(10), CHAR(10),
            'Jika memiliki bukti, simpan salinan pada tempat yang aman dan jangan mengubah berkas aslinya. Hindari menyebarkan bukti atau identitas pihak terkait ke ruang publik. Bukti dapat disampaikan melalui kanal resmi jika diminta dan jika hal itu terasa aman bagi Anda.',
            CHAR(10), CHAR(10),
            'Anda dapat bertanya terlebih dahulu tentang tahapan penanganan, pihak yang akan menerima informasi, dan cara menjaga kerahasiaan. Bila ada bahaya langsung, prioritaskan keselamatan dan hubungi layanan darurat atau petugas yang dapat membantu.'
        )
    UNION ALL
    SELECT
        'Dukungan Korban',
        'Memberikan Dukungan Awal kepada Penyintas',
        'dukungan-awal-untuk-penyintas',
        CONCAT(
            'Dengarkan cerita seseorang dengan tenang dan tanpa menyalahkan. Anda dapat mengatakan bahwa ia berhak merasa aman dan bahwa ia tidak harus menghadapi situasi ini sendirian. Hindari mendesak untuk menceritakan detail, mengambil keputusan, atau melapor sebelum ia siap, kecuali ada risiko keselamatan yang mendesak.',
            CHAR(10), CHAR(10),
            'Tanyakan dukungan apa yang dibutuhkan saat ini. Pilihan dapat mencakup menemani mencari bantuan, membantu menemukan informasi layanan, atau memberi ruang untuk beristirahat. Hormati kendali orang tersebut atas langkah berikutnya dan jaga informasi pribadinya.',
            CHAR(10), CHAR(10),
            'Jika keselamatan seseorang terancam, bantu mencari tempat aman dan hubungi petugas atau layanan darurat yang sesuai. Jangan menjanjikan kerahasiaan mutlak jika ada kewajiban keselamatan atau prosedur yang perlu dijelaskan.'
        )
) AS `articles`
INNER JOIN `education_categories` AS `category`
    ON `category`.`category_name` = `articles`.`category_name`;

COMMIT;

SELECT
    `category`.`category_name`,
    `article`.`title`,
    `article`.`slug`,
    `article`.`status`,
    `article`.`published_at`
FROM `education_contents` AS `article`
INNER JOIN `education_categories` AS `category`
    ON `category`.`id_edu_category` = `article`.`id_edu_category`
WHERE `article`.`slug` IN (
    'mengenali-bentuk-kekerasan-di-kampus',
    'menjaga-batas-pribadi-dan-mencegah-kekerasan',
    'cara-menyampaikan-laporan-dengan-aman',
    'dukungan-awal-untuk-penyintas'
)
ORDER BY `article`.`id_content` ASC;
