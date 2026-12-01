USE `pengaduan_sekolah`;

CREATE TABLE IF NOT EXISTS `complaint_attachments` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `complaint_id` INT(11) NOT NULL,
  `nama_file` VARCHAR(80) NOT NULL,
  `tanggal_upload` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_attachments_complaint` (`complaint_id`),
  UNIQUE KEY `uq_attachments_filename` (`nama_file`),
  CONSTRAINT `fk_attachments_complaint`
    FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
