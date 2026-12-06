<?php
/**
 * Targeted, repeatable policy correction. Dry-run by default.
 *
 * wp --skip-plugins=wp-linkedin-auto-publish,wptelegram,share-on-mastodon,max-autopost \
 *   --user=<administrator-id> eval-file scripts/update-cookie-policy.php
 * Apply with the final argument "apply", KRV_POLICY_EXPECTED_SHA and
 * KRV_POLICY_BACKUP set to an unused backup file outside the web root.
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit( "Run with WP-CLI.\n" );
}

if ( untrailingslashit( home_url() ) !== 'https://krivoshein.site' ) {
	WP_CLI::error( 'Unexpected site; policy update refused.' );
}

$post = get_page_by_path( 'politika-v-otnoshenii-obrabotki-personalnyh-dannyh', OBJECT, 'page' );
if ( ! $post instanceof WP_Post ) {
	WP_CLI::error( 'Policy page not found.' );
}

$original = $post->post_content;
$content  = str_replace(
	array(
		'с помощью сервисов <b>Яндекс.Метрика</b> и <b>Rambler Top100</b>',
		'<b>Яндекс.Метрика</b> и <b>Rambler Top100</b>',
		'Обезличенная статистика передаётся только в сервисы аналитики (Яндекс, Rambler)',
		'https://krivoshein.site/#gdpr_cookie_modal',
	),
	array(
		'с помощью сервиса <b>Яндекс.Метрика</b>',
		'<b>Яндекс.Метрика</b>',
		'Обезличенная статистика передаётся в Яндекс.Метрику',
		'#krv-cookie-settings',
	),
	$original
);
$content = preg_replace( '~^[ \t]*<span[^>]*>- <b>Rambler Top100</b>.*?</span><br>\r?\n~m', '', $content );
$content = str_replace(
	'3.5 На сайте показываются рекомендации Рекламной сети Яндекса (РСЯ). По умолчанию они включены до изменения настроек. Их можно отключить независимо от Яндекс.Метрики через настройки cookie или кнопкой «Только нужные».',
	'3.5 На сайте показываются рекомендации Рекламной сети Яндекса (РСЯ). Скрипты рекламы загружаются только после согласия в настройках cookie и могут оставаться выключенными независимо от Яндекс.Метрики.',
	$content
);

if ( false === strpos( $content, '3.5 На сайте показываются рекомендации Рекламной сети Яндекса' ) && false === strpos( $content, '3.5 На сайте могут показываться рекомендации Рекламной сети Яндекса' ) ) {
	$anchor = 'настройки cookie</a>.';
	$offset = strpos( $content, $anchor );
	if ( false === $offset ) {
		WP_CLI::error( 'Expected cookie settings paragraph is missing; update refused.' );
	}
	$offset += strlen( $anchor );
	$content = substr_replace(
		$content,
		'<br>' . "\n" . '      3.5 На сайте показываются рекомендации Рекламной сети Яндекса (РСЯ). Скрипты рекламы загружаются только после согласия в настройках cookie и могут оставаться выключенными независимо от Яндекс.Метрики.',
		$offset,
		0
	);
}

$honest = array(
	'Автоматически на сайте собирается только обезличенная статистика посещений с помощью сервиса <b>Яндекс.Метрика</b> при наличии вашего согласия.' =>
		'Автоматически на сайте собирается обезличенная статистика посещений с помощью сервиса <b>Яндекс Метрика</b>. Счётчик запускается сразу при заходе на сайт.',
	'      3.1 На сайте могут применяться cookie-файлы и аналитические счётчики для оценки посещаемости и удобства использования сайта, а именно:<br>
      <span style="margin-left: 20px; display: inline-block;">- <b>Яндекс.Метрика</b> (см. <a href="https://yandex.ru/legal/metrica_termsofuse/ru/" target="_blank" rel="noopener">условия использования</a>)</span><br>
      3.2 Эти инструменты собирают только обезличенные данные при условии вашего добровольного согласия.<br>
      3.3 Без вашего согласия указанные аналитические инструменты не будут применяться на сайте.<br>
      3.4 Пользователь вправе в любой момент отозвать согласие или отключить cookies в настройках браузера, а также управлять настройками cookie непосредственно на сайте через <a href="#krv-cookie-settings" class="cookie-settings-link">настройки cookie</a>.<br>
      3.5 На сайте показываются рекомендации Рекламной сети Яндекса (РСЯ). Скрипты рекламы загружаются только после согласия в настройках cookie и могут оставаться выключенными независимо от Яндекс.Метрики.' =>
		'      3.1 На сайте используются файлы cookie и счётчик <b>Яндекс Метрики</b>:<br>
      <span style="margin-left: 20px; display: inline-block;">- необходимые cookie запоминают тему оформления и ваш выбор в уведомлении о cookie;</span><br>
      <span style="margin-left: 20px; display: inline-block;">- <b>Яндекс Метрика</b> считает посещения (см. <a href="https://yandex.ru/legal/metrica_termsofuse/ru/" target="_blank" rel="noopener">условия использования</a>). Счётчик запускается сразу при заходе на сайт, ждать нажатия кнопки в баннере не нужно.</span><br>
      3.2 Метрика может получать обезличенные данные о визите: адрес страницы, источник перехода, тип устройства и браузера, приблизительный регион, действия на странице (клики и переходы). Это нужно, чтобы понимать, какие страницы читают и как сайтом пользуются.<br>
      3.3 Продолжая пользоваться сайтом, вы соглашаетесь на такую обработку.<br>
      3.4 Отключить Метрику кнопкой на сайте нельзя: счётчик уже работает при заходе. Можно включить блокировщик или запретить cookie и скрипты сторонних сайтов в настройках браузера. Есть и официальный способ Яндекса: <a href="https://yandex.ru/support/metrica/ru/general/opt-out" target="_blank" rel="noopener">блокировщик Яндекс Метрики</a>.<br>
      3.5 На сайте могут показываться рекомендации Рекламной сети Яндекса (РСЯ). Их скрипты загружаются только если вы согласились в настройках cookie. Рекламу можно не включать, это не влияет на работу Метрики. Управлять рекламой можно через <a href="#krv-cookie-settings" class="cookie-settings-link">настройки cookie</a>.',
	'    <div class="krivoshein-policy-h">4. Согласие на использование аналитических инструментов</div>
    <div class="krivoshein-policy-t">
      4.1 Для использования аналитических инструментов (<b>Яндекс.Метрика</b>) необходимо ваше добровольное согласие.<br>
      4.2 Давая согласие, вы подтверждаете, что ознакомлены с настоящей Политикой и условиями использования указанных сервисов, а также соглашаетесь на сбор и обработку обезличенных данных.<br>
      4.3 Отказ от согласия не повлияет на доступ к основному содержимому сайта.<br>
      4.4 Согласие может быть отозвано в любой момент путём уведомления на e‑mail, либо через <a href="#krv-cookie-settings" class="cookie-settings-link">настройки cookie</a>.
    </div>' =>
		'    <div class="krivoshein-policy-h">4. Согласие и отказ от аналитики</div>
    <div class="krivoshein-policy-t">
      4.1 Счётчик Яндекс Метрики работает сразу при заходе на сайт. Отдельное нажатие кнопки в уведомлении для этого не нужно.<br>
      4.2 Продолжая пользоваться сайтом, вы соглашаетесь на сбор обезличенной статистики, как описано в разделе 3.<br>
      4.3 Отказаться можно через настройки браузера, блокировщик или официальный <a href="https://yandex.ru/support/metrica/ru/general/opt-out" target="_blank" rel="noopener">блокировщик Яндекс Метрики</a>. Отказ не закрывает доступ к содержанию сайта.<br>
      4.4 Настройками cookie на сайте можно управлять только рекламой РСЯ, не Метрикой.
    </div>',
	'5.2 Обезличенная статистика передаётся в Яндекс.Метрику для подсчёта посещаемости при наличии вашего согласия.' =>
		'5.2 Обезличенная статистика посещений передаётся в Яндекс Метрику. Счётчик работает при заходе на сайт.',
);
foreach ( $honest as $from => $to ) {
	$content = str_replace( $from, $to, $content );
}

$rsya = array(
	'3.5 На сайте могут показываться рекомендации Рекламной сети Яндекса (РСЯ). Их скрипты загружаются только если вы согласились в настройках cookie. Рекламу можно не включать, это не влияет на работу Метрики. Управлять рекламой можно через <a href="#krv-cookie-settings" class="cookie-settings-link">настройки cookie</a>.' =>
		'3.5 На сайте показываются рекомендации Рекламной сети Яндекса (РСЯ). Они включаются, когда вы нажимаете «Понятно» в уведомлении о cookie. Отключить рекламу можно через «Настроить». Это не влияет на работу Метрики.',
	'4.4 Настройками cookie на сайте можно управлять только рекламой РСЯ, не Метрикой.' =>
		'4.4 Кнопка «Понятно» включает рекламу РСЯ. Отключить её можно через «Настроить». Метрику этими кнопками выключить нельзя.',
);
foreach ( $rsya as $from => $to ) {
	$content = str_replace( $from, $to, $content );
}

if ( false !== strpos( $content, 'при наличии вашего согласия' ) || false !== strpos( $content, 'без вашего согласия указанные аналитические' ) || false !== strpos( $content, 'Без вашего согласия указанные аналитические' ) ) {
	WP_CLI::error( 'A leftover claim that Metrika waits for consent remains; update refused.' );
}


if ( preg_match( '/rambler|top100|рамблер/iu', $content ) ) {
	WP_CLI::error( 'An obsolete service reference remains; update refused.' );
}

$meta_before = (string) get_post_meta( $post->ID, '_genesis_description', true );
$meta_after  = str_replace( ' и Rambler Top100', '', $meta_before );
$thumbnail   = (int) get_post_thumbnail_id( $post->ID );
$alt_before  = $thumbnail ? (string) get_post_meta( $thumbnail, '_wp_attachment_image_alt', true ) : '';
$alt_after   = str_replace( ' и Rambler Top100', '', $alt_before );
if ( preg_match( '/rambler|top100|рамблер/iu', $meta_after . $alt_after ) ) {
	WP_CLI::error( 'An obsolete metadata reference remains; update refused.' );
}

$sha = hash( 'sha256', $original );
WP_CLI::log( 'Policy ID: ' . $post->ID );
WP_CLI::log( 'Original content SHA256: ' . $sha );
WP_CLI::log( 'Updated content SHA256: ' . hash( 'sha256', $content ) );
WP_CLI::log( 'Content changed: ' . ( $content !== $original ? 'yes' : 'no' ) );
WP_CLI::log( 'Description changed: ' . ( $meta_after !== $meta_before ? 'yes' : 'no' ) );
WP_CLI::log( 'Featured-image alt changed: ' . ( $alt_after !== $alt_before ? 'yes' : 'no' ) );

if ( ! isset( $args[0] ) || 'apply' !== $args[0] ) {
	WP_CLI::success( 'Dry run only; no database writes.' );
	return;
}
if ( $content === $original && $meta_before === $meta_after && $alt_before === $alt_after ) {
	WP_CLI::success( 'Policy already updated.' );
	return;
}
if ( ! current_user_can( 'unfiltered_html' ) ) {
	WP_CLI::error( 'An administrator with unfiltered_html is required; update refused.' );
}
if ( getenv( 'KRV_POLICY_EXPECTED_SHA' ) !== $sha ) {
	WP_CLI::error( 'Policy changed since review; update refused.' );
}

$backup = getenv( 'KRV_POLICY_BACKUP' );
if ( ! $backup || file_exists( $backup ) || ! is_writable( dirname( $backup ) ) ) {
	WP_CLI::error( 'An unused, writable backup path is required.' );
}
$backup_dir = realpath( dirname( $backup ) );
$web_root   = realpath( ABSPATH );
if ( $backup_dir === $web_root || 0 === strpos( $backup_dir, $web_root . DIRECTORY_SEPARATOR ) ) {
	WP_CLI::error( 'Backup must be outside the public web root.' );
}
$saved = file_put_contents(
	$backup,
	wp_json_encode(
		array(
			'post'        => $post->to_array(),
			'description' => $meta_before,
			'thumbnail'   => array( 'ID' => $thumbnail, 'alt' => $alt_before ),
		),
		JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
	),
	LOCK_EX
);
if ( false === $saved ) {
	WP_CLI::error( 'Policy backup failed; update refused.' );
}
chmod( $backup, 0600 );

if ( $content !== $original ) {
	// An unrelated legacy template may no longer exist in the active block theme.
	// Empty page_template skips revalidation without changing its stored metadata.
	$result = wp_update_post(
		array( 'ID' => $post->ID, 'post_content' => wp_slash( $content ), 'page_template' => '' ),
		true
	);
	if ( is_wp_error( $result ) ) {
		WP_CLI::error( $result->get_error_message() );
	}
}
update_post_meta( $post->ID, '_genesis_description', $meta_after );
if ( $thumbnail && $alt_after !== $alt_before ) {
	update_post_meta( $thumbnail, '_wp_attachment_image_alt', $alt_after );
	clean_post_cache( $thumbnail );
}
clean_post_cache( $post->ID );
WP_CLI::success( 'Policy, description and featured-image alt updated; originals backed up.' );
