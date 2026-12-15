/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `ajustes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ajustes` (
  `clave` varchar(60) NOT NULL,
  `valor` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `api_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `api_tokens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `nombre` varchar(60) NOT NULL,
  `token` varchar(64) NOT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `api_tokens_token_unique` (`token`),
  KEY `api_tokens_user_id_index` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categories` (
  `id` int(10) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `comanders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `comanders` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `cotizacion_folios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cotizacion_folios` (
  `serie` varchar(20) NOT NULL,
  `ultimo` int(10) unsigned NOT NULL,
  PRIMARY KEY (`serie`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `cotizacion_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cotizacion_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `cotizacion_id` bigint(20) unsigned NOT NULL,
  `empresa` varchar(10) DEFAULT NULL,
  `codigo` varchar(100) NOT NULL,
  `descripcion` varchar(500) DEFAULT NULL,
  `moneda` varchar(5) NOT NULL DEFAULT 'MXN',
  `precios` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`precios`)),
  `precio_manual` decimal(14,2) DEFAULT NULL,
  `cantidad` decimal(12,2) NOT NULL DEFAULT 1.00,
  `unidad` varchar(20) NOT NULL DEFAULT 'PZA.',
  `tiempo_entrega` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `canal` varchar(30) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cotizacion_items_cotizacion_id_index` (`cotizacion_id`),
  CONSTRAINT `cotizacion_items_cotizacion_id_foreign` FOREIGN KEY (`cotizacion_id`) REFERENCES `cotizaciones` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `cotizaciones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cotizaciones` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `fecha` date NOT NULL,
  `folio` varchar(60) DEFAULT NULL,
  `vigencia` varchar(60) DEFAULT NULL,
  `cliente_empresa` varchar(191) DEFAULT NULL,
  `cliente_atencion` varchar(191) DEFAULT NULL,
  `cliente_telefono` varchar(60) DEFAULT NULL,
  `condiciones_pago` varchar(191) DEFAULT NULL,
  `terminos` text DEFAULT NULL,
  `emisor` varchar(191) DEFAULT NULL,
  `emisor_email` varchar(191) DEFAULT NULL,
  `emisor_telefono` varchar(60) DEFAULT NULL,
  `precio_base` varchar(30) NOT NULL DEFAULT 'precio_lista',
  `descuento_pct` decimal(5,2) NOT NULL DEFAULT 0.00,
  `iva_pct` decimal(5,2) NOT NULL DEFAULT 16.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `serie` varchar(20) DEFAULT NULL,
  `folio_numero` int(10) unsigned DEFAULT NULL,
  `cliente_email` varchar(191) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cotizaciones_user_id_unique` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `cotizaciones_historial`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cotizaciones_historial` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `folio` varchar(80) DEFAULT NULL,
  `moneda` varchar(5) NOT NULL,
  `fecha` date DEFAULT NULL,
  `cliente_empresa` varchar(191) DEFAULT NULL,
  `emisor` varchar(191) DEFAULT NULL,
  `total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `datos` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`datos`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `serie` varchar(20) DEFAULT NULL,
  `folio_numero` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cotizaciones_historial_user_id_index` (`user_id`),
  KEY `cotizaciones_historial_serie_index` (`serie`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `countries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `countries` (
  `id` bigint(20) unsigned NOT NULL,
  `name` varchar(191) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `documents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `url` varchar(255) DEFAULT NULL,
  `type` varchar(30) DEFAULT NULL,
  `description` varchar(100) DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `existencia_overrides`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `existencia_overrides` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `empresa` varchar(10) NOT NULL,
  `id_producto` int(10) unsigned NOT NULL,
  `id_almacen` int(10) unsigned NOT NULL,
  `codigo` varchar(100) DEFAULT NULL,
  `nombre` varchar(191) DEFAULT NULL,
  `cantidad_manual` decimal(12,2) DEFAULT NULL,
  `cantidad_erp_al_editar` decimal(12,2) DEFAULT NULL,
  `oculto` tinyint(1) NOT NULL DEFAULT 0,
  `de_baja` tinyint(1) NOT NULL DEFAULT 0,
  `de_baja_at` timestamp NULL DEFAULT NULL,
  `de_baja_by` int(10) unsigned DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `cantidad_temporal` decimal(12,2) DEFAULT NULL,
  `oculto_by` bigint(20) unsigned DEFAULT NULL,
  `oculto_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `existencia_overrides_empresa_id_producto_id_almacen_unique` (`empresa`,`id_producto`,`id_almacen`),
  KEY `existencia_overrides_de_baja_by_foreign` (`de_baja_by`),
  KEY `existencia_overrides_updated_by_foreign` (`updated_by`),
  CONSTRAINT `existencia_overrides_de_baja_by_foreign` FOREIGN KEY (`de_baja_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `existencia_overrides_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `folio_secuencias`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `folio_secuencias` (
  `serie` varchar(20) NOT NULL,
  `ultimo` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`serie`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `oauth_access_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `oauth_access_tokens` (
  `id` varchar(100) NOT NULL,
  `user_id` bigint(20) DEFAULT NULL,
  `client_id` int(10) unsigned NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `scopes` text DEFAULT NULL,
  `revoked` tinyint(1) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `oauth_access_tokens_user_id_index` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `oauth_auth_codes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `oauth_auth_codes` (
  `id` varchar(100) NOT NULL,
  `user_id` bigint(20) NOT NULL,
  `client_id` int(10) unsigned NOT NULL,
  `scopes` text DEFAULT NULL,
  `revoked` tinyint(1) NOT NULL,
  `expires_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `oauth_clients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `oauth_clients` (
  `id` int(10) unsigned NOT NULL,
  `user_id` bigint(20) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `secret` varchar(100) NOT NULL,
  `redirect` text NOT NULL,
  `personal_access_client` tinyint(1) NOT NULL,
  `password_client` tinyint(1) NOT NULL,
  `revoked` tinyint(1) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `oauth_clients_user_id_index` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `oauth_personal_access_clients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `oauth_personal_access_clients` (
  `id` int(10) unsigned NOT NULL,
  `client_id` int(10) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `oauth_personal_access_clients_client_id_index` (`client_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `oauth_refresh_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `oauth_refresh_tokens` (
  `id` varchar(100) NOT NULL,
  `access_token_id` varchar(100) NOT NULL,
  `revoked` tinyint(1) NOT NULL,
  `expires_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `oauth_refresh_tokens_access_token_id_index` (`access_token_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `password_resets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_resets` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  KEY `password_resets_email_index` (`email`(191))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `permission_role`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `permission_role` (
  `role_id` int(10) unsigned NOT NULL,
  `permission_id` int(10) unsigned NOT NULL,
  KEY `role_id_fk_773672` (`role_id`),
  KEY `permission_id_fk_773672` (`permission_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `permissions` (
  `id` int(10) unsigned NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `price_rules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `price_rules` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(255) NOT NULL,
  `tipo` varchar(10) NOT NULL,
  `porcentaje` decimal(5,2) NOT NULL,
  `buscar` varchar(255) DEFAULT NULL,
  `campo` varchar(10) NOT NULL DEFAULT 'ambos',
  `incluidos` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`incluidos`)),
  `columnas` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`columnas`)),
  `niveles` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`niveles`)),
  `usuarios` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`usuarios`)),
  `usuarios_excluidos` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`usuarios_excluidos`)),
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `marcas` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`marcas`)),
  `orden` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `producto_bajas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `producto_bajas` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `empresa` varchar(10) NOT NULL,
  `codigo` varchar(100) NOT NULL,
  `id_erp` int(10) unsigned DEFAULT NULL,
  `nombre` varchar(191) DEFAULT NULL,
  `dado_de_baja_por` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `producto_bajas_empresa_codigo_unique` (`empresa`,`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(191) DEFAULT NULL,
  `name2` varchar(191) DEFAULT NULL,
  `description_short` varchar(191) DEFAULT NULL,
  `description_supplier` varchar(300) DEFAULT NULL,
  `brand` varchar(80) DEFAULT NULL,
  `kind_of_product` varchar(191) DEFAULT NULL,
  `clasification_code` int(11) DEFAULT NULL,
  `active` int(11) DEFAULT NULL,
  `base_currency` varchar(50) DEFAULT NULL,
  `rotation` varchar(50) DEFAULT NULL,
  `characteristic1` varchar(50) DEFAULT NULL,
  `characteristic2` varchar(50) DEFAULT NULL,
  `characteristic3` varchar(50) DEFAULT NULL,
  `characteristic4` varchar(50) DEFAULT NULL,
  `characteristic5` varchar(50) DEFAULT NULL,
  `list_price` decimal(9,2) DEFAULT NULL,
  `price1` decimal(9,2) DEFAULT NULL,
  `price2` decimal(9,2) DEFAULT NULL,
  `price3` decimal(9,2) DEFAULT NULL,
  `price4` decimal(9,2) DEFAULT NULL,
  `price5` decimal(9,2) DEFAULT NULL,
  `idERP` varchar(11) DEFAULT NULL,
  `idERP_empresa` varchar(10) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `role_user`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `role_user` (
  `user_id` int(10) unsigned NOT NULL,
  `role_id` int(10) unsigned NOT NULL,
  KEY `user_id_fk_773681` (`user_id`),
  KEY `role_id_fk_773681` (`role_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `roles` (
  `id` int(10) unsigned NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sessions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(191) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `loggedin` varchar(191) DEFAULT NULL,
  `ip` varchar(191) DEFAULT NULL,
  `device` varchar(191) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `stocks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stocks` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_warehouse` int(11) NOT NULL,
  `id_product` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `first_name` varchar(255) NOT NULL,
  `last_name` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `profession` varchar(255) DEFAULT NULL,
  `city` varchar(255) DEFAULT NULL,
  `country_id` int(10) unsigned DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `postcode` varchar(255) DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  `bio` longtext DEFAULT NULL,
  `subscription` varchar(255) DEFAULT NULL,
  `paid_amount` int(11) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` datetime DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `level` int(11) DEFAULT NULL,
  `aumento` tinyint(1) NOT NULL DEFAULT 0,
  `aumento_porcentaje` decimal(5,2) DEFAULT NULL,
  `active_flag` int(11) DEFAULT NULL,
  `id_ERP_customer_1` int(11) DEFAULT NULL,
  `id_ERP_customer_2` int(11) DEFAULT NULL,
  `id_ERP_customer_3` int(11) DEFAULT NULL,
  `RFC` varchar(191) DEFAULT NULL,
  `business_name` varchar(191) DEFAULT NULL,
  `user_ip` int(11) DEFAULT NULL,
  `agrupar_existencias` tinyint(1) NOT NULL DEFAULT 0,
  `ver_ocultos_existencias` tinyint(1) NOT NULL DEFAULT 0,
  `cotizacion_serie` varchar(20) DEFAULT NULL,
  `cotizacion_email` varchar(191) DEFAULT NULL,
  `cotizacion_telefono` varchar(60) DEFAULT NULL,
  `ultima_conexion` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `warehouses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `warehouses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `idERP` int(11) DEFAULT NULL,
  `idERP_empresa` varchar(10) DEFAULT NULL,
  `almacen_erp_id` int(10) unsigned DEFAULT NULL,
  `name` varchar(191) DEFAULT NULL,
  `alias` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (150,'2014_10_12_100000_create_password_resets_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (151,'2016_06_01_000001_create_oauth_auth_codes_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (152,'2016_06_01_000002_create_oauth_access_tokens_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (153,'2016_06_01_000003_create_oauth_refresh_tokens_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (154,'2016_06_01_000004_create_oauth_clients_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (155,'2016_06_01_000005_create_oauth_personal_access_clients_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (156,'2019_12_23_000001_create_permissions_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (157,'2019_12_23_000002_create_roles_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (158,'2019_12_23_000003_create_users_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (159,'2019_12_23_000004_create_categories_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (160,'2019_12_23_000005_create_questions_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (161,'2019_12_23_000006_create_options_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (162,'2019_12_23_000007_create_results_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (163,'2019_12_23_000008_create_permission_role_pivot_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (164,'2019_12_23_000009_create_role_user_pivot_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (165,'2019_12_23_000010_create_question_result_pivot_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (166,'2019_12_23_000011_add_relationship_fields_to_questions_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (167,'2019_12_23_000012_add_relationship_fields_to_options_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (168,'2019_12_23_000013_add_relationship_fields_to_results_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (169,'2021_11_09_155529_create_lists_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (170,'2021_11_10_090839_create_companies_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (171,'2021_11_10_090856_create_accounts_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (172,'2021_11_10_115322_create_countries_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (173,'2021_11_10_115336_create_industries_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (174,'2021_11_17_152855_create_cities_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (175,'2021_11_17_152904_create_regions_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (176,'2021_11_18_090658_create_list_items_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (177,'2022_02_02_102333_create_ranks_table',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (178,'2022_02_02_111321_create_reason_awards_table',4);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (179,'2022_02_02_111455_create_type_medals_table',5);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (180,'2022_02_03_123640_create_services_table',6);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (181,'2022_02_03_124324_create_reviews_table',7);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (182,'2022_02_10_121242_create_abbreviations_table',8);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (183,'2022_02_21_080731_create_newsletters_table',9);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (184,'2022_02_21_112249_create_media_table',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (185,'2022_02_21_122422_create_contents_table',11);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (186,'2022_02_21_130846_create_faq_categories_table',12);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (187,'2022_02_21_130907_create_faqs_table',13);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (188,'2022_02_21_165748_create_writing_points_table',14);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (189,'2022_02_21_165807_create_news_table',15);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (190,'2022_02_22_070328_create_supports_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (191,'2022_02_22_121936_create_contacts_table',17);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (192,'2022_02_23_103314_create_countries_table',18);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (193,'2022_02_23_121259_create_teams_table',19);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (194,'2022_01_17_072650_create_comanders_table',20);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (195,'2026_08_17_000001_add_aumento_to_users_table',20);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (196,'2026_09_17_213826_add_id_erp_empresa_to_products_table',21);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (197,'2026_09_24_004608_add_id_erp_empresa_to_warehouses_table',22);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (198,'2026_09_28_203917_add_alias_to_warehouses_table',23);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (199,'2026_09_29_032523_create_existencia_overrides_table',24);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (200,'2026_10_12_000001_create_price_rules_table',25);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (201,'2026_10_19_000001_add_codigo_nombre_to_existencia_overrides_table',26);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (202,'2026_10_19_000001_add_usuarios_to_price_rules_table',27);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (203,'2026_10_20_000001_add_excluidos_to_price_rules_table',28);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (204,'2026_10_20_000002_rename_excluidos_to_incluidos_on_price_rules_table',29);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (205,'2026_10_23_000001_create_producto_bajas_table',30);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (206,'2026_11_09_000001_add_usuarios_excluidos_to_price_rules_table',31);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (207,'2026_11_09_000002_add_agrupar_existencias_to_users_table',32);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (208,'2026_11_10_000001_create_cotizaciones_tables',33);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (209,'2026_11_11_000001_create_folio_secuencias_table',34);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (210,'2026_11_12_000001_add_ver_ocultos_existencias_to_users_table',35);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (211,'2026_11_13_000001_add_canal_to_cotizacion_items',36);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (212,'2026_11_14_000001_create_cotizaciones_historial_table',37);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (213,'2026_11_17_000001_add_serie_folio_cotizaciones',38);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (214,'2026_11_21_000001_add_marcas_to_price_rules_table',39);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (215,'2026_11_23_000001_create_api_tokens_table',40);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (216,'2026_11_26_000001_add_emisor_contacto_to_users_table',41);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (217,'2026_11_26_000002_folios_orden_reglas_cantidad_temporal',42);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (218,'2026_11_26_000003_add_cliente_email_to_cotizaciones_table',43);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (219,'2026_11_27_000001_add_oculto_by_to_existencia_overrides_table',44);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (220,'2026_12_14_000001_ultima_conexion_y_ajustes',45);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (277,'0001_01_01_000000_create_users_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (278,'0001_01_01_000001_create_cache_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (279,'0001_01_01_000002_create_jobs_table',1);
