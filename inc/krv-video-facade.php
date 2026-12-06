<?php
/**
 * Click-to-load facade for third-party video iframes (YouTube, VK Video, Rutube).
 *
 * Nothing from the video host loads until the visitor clicks. YouTube plays
 * from youtube-nocookie.com. The YouTube preview is fetched once by the server
 * and stored in uploads/krv-video/, so visitors never hit i.ytimg.com.
 *
 * @package drslon-blog
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Detect a supported video iframe src.
 *
 * @return array{provider: string, label: string, id: string, play: string}|null
 */
function krv_video_facade_parse( string $src ): ?array {
	$src = html_entity_decode( $src, ENT_QUOTES );
	if ( preg_match( '~^https?://(?:www\.)?youtube(?:-nocookie)?\.com/embed/([A-Za-z0-9_-]{11})~', $src, $m ) ) {
		$q = (string) wp_parse_url( $src, PHP_URL_QUERY );
		parse_str( $q, $args );
		$args['autoplay'] = '1';
		$args['rel']      = '0';
		return array(
			'provider' => 'youtube',
			'label'    => 'YouTube',
			'id'       => $m[1],
			'play'     => 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?' . http_build_query( $args ),
		);
	}
	if ( preg_match( '~^https?://(?:www\.)?(?:vk\.com|vkvideo\.ru)/video_ext\.php~', $src ) ) {
		return array(
			'provider' => 'vk',
			'label'    => 'VK Видео',
			'id'       => '',
			'play'     => $src . ( strpos( $src, '?' ) === false ? '?' : '&' ) . 'autoplay=1',
		);
	}
	if ( preg_match( '~^https?://(?:www\.)?rutube\.ru/play/embed/~', $src ) ) {
		return array(
			'provider' => 'rutube',
			'label'    => 'Rutube',
			'id'       => '',
			'play'     => $src . ( strpos( $src, '?' ) === false ? '?' : '&' ) . 'autoplay=1',
		);
	}
	return null;
}

/**
 * Local URL of a cached YouTube preview; downloads it once if missing.
 */
function krv_video_facade_thumb( string $id ): string {
	$uploads = wp_upload_dir( null, false );
	if ( ! empty( $uploads['error'] ) ) {
		return '';
	}
	$dir  = trailingslashit( $uploads['basedir'] ) . 'krv-video';
	$file = $dir . '/' . $id . '.jpg';
	$url  = trailingslashit( $uploads['baseurl'] ) . 'krv-video/' . $id . '.jpg';
	if ( is_file( $file ) ) {
		return $url;
	}
	$miss = 'krv_video_thumb_miss_' . $id;
	if ( get_transient( $miss ) ) {
		return '';
	}
	foreach ( array( 'maxresdefault', 'hqdefault' ) as $size ) {
		$res = wp_remote_get( 'https://i.ytimg.com/vi/' . $id . '/' . $size . '.jpg', array( 'timeout' => 6 ) );
		if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
			continue;
		}
		$body = (string) wp_remote_retrieve_body( $res );
		if ( strlen( $body ) < 2000 ) {
			continue; // YouTube returns a tiny grey stub for missing sizes.
		}
		if ( wp_mkdir_p( $dir ) && false !== file_put_contents( $file, $body ) ) {
			return $url;
		}
	}
	set_transient( $miss, 1, DAY_IN_SECONDS );
	return '';
}

/**
 * Replace video iframes in rendered content with a facade button.
 */
function krv_video_facade_filter( string $content ): string {
	if ( is_admin() || is_feed() || stripos( $content, '<iframe' ) === false ) {
		return $content;
	}
	return (string) preg_replace_callback(
		'~<iframe\b([^>]*)>\s*</iframe>~i',
		static function ( array $m ): string {
			$attrs = $m[1];
			if ( ! preg_match( '~\bsrc=(["\'])(.*?)\1~i', $attrs, $s ) ) {
				return $m[0];
			}
			$video = krv_video_facade_parse( $s[2] );
			if ( null === $video ) {
				return $m[0];
			}
			$title = preg_match( '~\btitle=(["\'])(.*?)\1~i', $attrs, $t ) ? html_entity_decode( $t[2], ENT_QUOTES ) : '';
			if ( $title === '' || preg_match( '~^Видео (YouTube|VK|Rutube)~u', $title ) ) {
				$title = array(
					'youtube' => 'Видео на YouTube',
					'vk'      => 'Видео в VK Видео',
					'rutube'  => 'Видео на Rutube',
				)[ $video['provider'] ];
			}
			$style = preg_match( '~\bstyle=(["\'])(.*?)\1~i', $attrs, $st ) ? $st[2] : '';
			$class = 'krv-vf krv-vf--' . $video['provider'] . ( $style === '' ? ' krv-vf--block' : '' );
			$thumb = 'youtube' === $video['provider'] ? krv_video_facade_thumb( $video['id'] ) : '';
			$GLOBALS['krv_video_facade_used'] = true;

			$html  = '<button type="button" class="' . esc_attr( $class ) . '"';
			$html .= $style !== '' ? ' style="' . esc_attr( $style ) . '"' : '';
			$html .= ' data-krv-video="' . esc_url( $video['play'] ) . '" data-krv-title="' . esc_attr( $title ) . '"';
			$html .= ' aria-label="' . esc_attr( 'Смотреть видео: ' . $title ) . '">';
			if ( $thumb !== '' ) {
				$html .= '<img class="krv-vf__img" src="' . esc_url( $thumb ) . '" alt="" loading="lazy" decoding="async">';
			}
			$html .= '<span class="krv-vf__play" aria-hidden="true"></span>';
			$html .= '<span class="krv-vf__note">' . esc_html( $title ) . '<small>Видео загрузится с ' . esc_html( $video['label'] ) . ' после нажатия</small></span>';
			$html .= '</button>';
			return $html;
		},
		$content
	);
}
add_filter( 'the_content', 'krv_video_facade_filter', 50 );

/**
 * Styles and click handler, printed only on pages that got a facade.
 */
function krv_video_facade_footer(): void {
	if ( empty( $GLOBALS['krv_video_facade_used'] ) ) {
		return;
	}
	?>
<style id="krv-video-facade-css">
.krv-vf{display:block;padding:0;margin:0;border:0;border-radius:12px;overflow:hidden;cursor:pointer;background:#0f1419;color:#fff;font:inherit;text-align:left}
.krv-vf--block{position:relative;width:100%;aspect-ratio:16/9;margin:16px 0}
.krv-vf__img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:.85;transition:opacity .2s}
.krv-vf:hover .krv-vf__img,.krv-vf:focus-visible .krv-vf__img{opacity:1}
.krv-vf__play{position:absolute;left:50%;top:50%;width:72px;height:50px;margin:-25px 0 0 -36px;border-radius:14px;background:rgba(0,0,0,.72);transition:background .2s}
.krv-vf__play::after{content:"";position:absolute;left:29px;top:15px;border-style:solid;border-width:10px 0 10px 17px;border-color:transparent transparent transparent #fff}
.krv-vf:hover .krv-vf__play,.krv-vf:focus-visible .krv-vf__play{background:#e5322d}
.krv-vf__note{position:absolute;left:0;right:0;bottom:0;padding:28px 16px 12px;background:linear-gradient(transparent,rgba(0,0,0,.78));font-size:15px;line-height:1.35;font-weight:600}
.krv-vf__note small{display:block;font-weight:400;font-size:12px;opacity:.8;margin-top:2px}
.krv-vf:focus-visible{outline:3px solid #4c8bf5;outline-offset:2px}
</style>
<script id="krv-video-facade-js">
document.addEventListener('click',function(e){var b=e.target.closest&&e.target.closest('button[data-krv-video]');if(!b)return;var f=document.createElement('iframe');f.src=b.getAttribute('data-krv-video');f.title=b.getAttribute('data-krv-title')||'';f.setAttribute('allow','accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; fullscreen');f.setAttribute('allowfullscreen','');f.setAttribute('referrerpolicy','strict-origin-when-cross-origin');var s=b.getAttribute('style');if(s){f.setAttribute('style',s);}else{f.style.cssText='display:block;width:100%;aspect-ratio:16/9;border:0;margin:16px 0';}b.replaceWith(f);f.focus();});
</script>
	<?php
}
add_action( 'wp_footer', 'krv_video_facade_footer', 30 );
