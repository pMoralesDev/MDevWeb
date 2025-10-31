<?php
/**
 * Plugin Name: MBroker
 * Description: Analiza mercados cada 15 minutos y envía alertas a Telegram.
 * Version: 0.1
 * Author: PMoralesDev
 */

if (!defined('ABSPATH')) {
    exit;
}

register_activation_hook(__FILE__, 'mbroker_activate');
/**
 * Programa el evento de cron cuando se activa el plugin.
 */
function mbroker_activate(): void
{
    if (!wp_next_scheduled('mbroker_run_analysis')) {
        wp_schedule_event(time(), 'every_fifteen_minutes', 'mbroker_run_analysis');
    }
}

register_deactivation_hook(__FILE__, 'mbroker_deactivate');
/**
 * Elimina el evento de cron al desactivar el plugin.
 */
function mbroker_deactivate(): void
{
    $timestamp = wp_next_scheduled('mbroker_run_analysis');
    if ($timestamp) {
        wp_unschedule_event($timestamp, 'mbroker_run_analysis');
    }
}

add_filter('cron_schedules', 'mbroker_cron_schedules');
/**
 * Añade un intervalo de 15 minutos al cron.
 *
 * @param array<string, array<string, mixed>> $schedules Horarios registrados.
 * @return array<string, array<string, mixed>>
 */
function mbroker_cron_schedules(array $schedules): array
{
    $schedules['every_fifteen_minutes'] = array(
        'interval' => 15 * MINUTE_IN_SECONDS,
        'display'  => __('Every 15 Minutes', 'mbroker'),
    );

    return $schedules;
}

add_action('mbroker_run_analysis', 'mbroker_do_analysis');
/**
 * Ejecuta el análisis y dispara alertas si corresponde.
 */
function mbroker_do_analysis(): void
{
    $api_url       = get_option('mbroker_api_url');
    $api_key       = get_option('mbroker_api_key');
    $telegram_bot  = get_option('mbroker_telegram_bot');
    $telegram_chat = get_option('mbroker_telegram_chat');

    if (empty($api_url) || empty($api_key)) {
        return;
    }

    $request_url = add_query_arg(array('c' => $api_key), $api_url);
    $response    = wp_remote_get(
        $request_url,
        array(
            'timeout' => 15,
        )
    );

    if (is_wp_error($response)) {
        return;
    }

    $status_code = (int) wp_remote_retrieve_response_code($response);
    if ($status_code < 200 || $status_code >= 300) {
        return;
    }

    $body = wp_remote_retrieve_body($response);
    $data = json_decode($body, true);

    if (empty($data) || !is_array($data)) {
        return;
    }

    $signals = array();

    foreach ($data as $item) {
        $symbol = isset($item['symbol']) ? (string) $item['symbol'] : '';
        $price  = isset($item['price']) ? (float) $item['price'] : null;

        if ($symbol === 'XAUUSD' && $price !== null && $price > 2400) {
            $signals[] = sprintf(
                /* translators: %s: Precio */
                __('Oro por encima de 2400 (%s)', 'mbroker'),
                $item['price']
            );
        }
    }

    if (!empty($signals) && !empty($telegram_bot) && !empty($telegram_chat)) {
        foreach ($signals as $signal) {
            mbroker_send_telegram($telegram_bot, $telegram_chat, $signal);
        }
    }
}

/**
 * Envía mensajes a un chat de Telegram.
 *
 * @param string $bot_token Token del bot.
 * @param string $chat_id   ID del chat.
 * @param string $text      Contenido del mensaje.
 */
function mbroker_send_telegram(string $bot_token, string $chat_id, string $text): void
{
    $url  = sprintf('https://api.telegram.org/bot%s/sendMessage', $bot_token);
    $args = array(
        'body'    => array(
            'chat_id' => $chat_id,
            'text'    => $text,
        ),
        'timeout' => 10,
    );

    wp_remote_post($url, $args);
}

add_action('admin_menu', 'mbroker_admin_menu');
/**
 * Registra la página de ajustes.
 */
function mbroker_admin_menu(): void
{
    add_options_page(
        'MBroker',
        'MBroker',
        'manage_options',
        'mbroker',
        'mbroker_settings_page'
    );
}

/**
 * Renderiza la página de ajustes del plugin.
 */
function mbroker_settings_page(): void
{
    if (!current_user_can('manage_options')) {
        return;
    }

    $saved = false;
    if (isset($_POST['mbroker_save'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
        check_admin_referer('mbroker_save_settings', 'mbroker_nonce');

        update_option('mbroker_api_url', sanitize_text_field(wp_unslash($_POST['mbroker_api_url'] ?? ''))); // phpcs:ignore WordPress.Security.NonceVerification.Missing
        update_option('mbroker_api_key', sanitize_text_field(wp_unslash($_POST['mbroker_api_key'] ?? ''))); // phpcs:ignore WordPress.Security.NonceVerification.Missing
        update_option('mbroker_telegram_bot', sanitize_text_field(wp_unslash($_POST['mbroker_telegram_bot'] ?? ''))); // phpcs:ignore WordPress.Security.NonceVerification.Missing
        update_option('mbroker_telegram_chat', sanitize_text_field(wp_unslash($_POST['mbroker_telegram_chat'] ?? ''))); // phpcs:ignore WordPress.Security.NonceVerification.Missing

        $saved = true;
    }

    $api_url       = get_option('mbroker_api_url', '');
    $api_key       = get_option('mbroker_api_key', '');
    $telegram_bot  = get_option('mbroker_telegram_bot', '');
    $telegram_chat = get_option('mbroker_telegram_chat', '');
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('MBroker', 'mbroker'); ?></h1>
        <?php if ($saved) : ?>
            <div class="notice notice-success is-dismissible">
                <p><?php esc_html_e('Guardado.', 'mbroker'); ?></p>
            </div>
        <?php endif; ?>
        <form method="post">
            <?php wp_nonce_field('mbroker_save_settings', 'mbroker_nonce'); ?>
            <table class="form-table" role="presentation">
                <tbody>
                    <tr>
                        <th scope="row">
                            <label for="mbroker_api_url"><?php esc_html_e('API URL', 'mbroker'); ?></label>
                        </th>
                        <td>
                            <input name="mbroker_api_url" type="text" id="mbroker_api_url" value="<?php echo esc_attr($api_url); ?>" class="regular-text" />
                            <p class="description">
                                <?php esc_html_e('Ej: https://api.tradingeconomics.com/markets/symbol/XAU:CUR', 'mbroker'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="mbroker_api_key"><?php esc_html_e('API Key', 'mbroker'); ?></label>
                        </th>
                        <td>
                            <input name="mbroker_api_key" type="text" id="mbroker_api_key" value="<?php echo esc_attr($api_key); ?>" class="regular-text" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="mbroker_telegram_bot"><?php esc_html_e('Telegram Bot Token', 'mbroker'); ?></label>
                        </th>
                        <td>
                            <input name="mbroker_telegram_bot" type="text" id="mbroker_telegram_bot" value="<?php echo esc_attr($telegram_bot); ?>" class="regular-text" />
                            <p class="description">
                                <?php esc_html_e('Crea un bot con @BotFather y pega aquí el token.', 'mbroker'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="mbroker_telegram_chat"><?php esc_html_e('Telegram Chat ID', 'mbroker'); ?></label>
                        </th>
                        <td>
                            <input name="mbroker_telegram_chat" type="text" id="mbroker_telegram_chat" value="<?php echo esc_attr($telegram_chat); ?>" class="regular-text" />
                            <p class="description">
                                <?php esc_html_e('Puede ser tu user ID o el ID de un grupo donde hayas añadido el bot.', 'mbroker'); ?>
                            </p>
                        </td>
                    </tr>
                </tbody>
            </table>
            <input type="hidden" name="mbroker_save" value="1" />
            <?php submit_button(); ?>
        </form>
    </div>
    <?php
}
