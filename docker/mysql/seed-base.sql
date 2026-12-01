-- Dados iniciais sem usuarios, saldos, jogadas ou credenciais.
-- O install.sh preenche nome, dominio e a chave da API externa.

INSERT INTO `config` (
  `website_name`, `websiteurl`, `description`, `keywords`,
  `activate_bonus`, `value_bonus`, `favicon`, `logomarca`,
  `minimodeposit`, `minimosaque`, `maxsaque`, `maxautomatico`, `maintenance`,
  `cpa_value`, `cpa_chance`, `cpa_min`, `ngr_percent`, `sub_percent`, `rev_fake`,
  `bonus_percentage`, `bonus_type`, `wallet_ggr`, `ggr_percent`, `rollover`, `base_rollover`,
  `affiliate_auto`, `max_risk`, `manage_risk`, `daily_limit_whitdrawal`, `auto_withdraw`,
  `maxauto_withdraw`, `daily_max_auto_withdraw`, `tax_active`, `tax_withdraw`,
  `primary_color`, `tenant_id`, `bg_color`, `surface_color`, `border_radius`, `font`,
  `w_min_affiliate`, `w_max_affiliate`, `dl_affiliate`
) VALUES (
  'Cassino', 'http://localhost', 'Cassino online', 'cassino, apostas',
  0, 1, '', '',
  10, 30, 300, 0, 0,
  5.00, 100, 10.00, 40, 10, 0,
  0, 'bonus', 0.00, 17, 30, 1,
  0, 500.00, 0, 1, 0,
  300, 2000.00, 1, 3,
  '#FF1F25', '', '#171717', '#000000', '9999px', 'Poppins',
  10000.00, 1000000.00, 1
);

INSERT INTO `social_url` (`instagram_url`, `whatsapp_url`, `telegram_url`, `youtube_url`, `jivo_url`)
VALUES (NULL, NULL, NULL, NULL, NULL);

INSERT INTO `game_providers` (`provider_name`, `agent_code`, `agent_token`, `agent_secret`, `is_active`) VALUES
('FIVERS', '', '', '', 1),
('XGAMING', '', '', '', 0),
('HYPERTECH', '', '', '', 0),
('TTL', '', '', '', 0),
('DRAKON', '', '', '', 0);

INSERT INTO `gateways` (`gateway_name`, `gateway_id`, `gateway_secret`, `is_active`, `show_admin`, `position`) VALUES
('CajuPay', '', '', 1, 1, 1),
('Ezzebank', '', '', 0, 0, 100),
('Suitpay', '', '', 0, 0, 100),
('Bspay', '', '', 0, 0, 100),
('Primepag', '', '', 0, 0, 100),
('GatewayPass', '', '', 0, 0, 100);
