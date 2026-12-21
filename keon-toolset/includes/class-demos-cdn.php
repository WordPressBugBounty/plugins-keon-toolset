<?php
// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Starter site files: Cloudflare Pages first, GitLab as fallback.
 *
 * GitLab allows 500 unauthenticated API requests a minute per IP, and shared
 * hosts put hundreds of sites behind one IP. The demos repo
 * (btdevs/bt-toolset-demos) is mirrored as static files on Cloudflare Pages, at
 * the same paths as in the repo. Every list and demo file is read from there
 * first; GitLab is only used when the Pages copy is missing or broken.
 *
 * The base URL is KEON_TOOLSET_DEMOS_CDN (can be defined in wp-config.php),
 * filterable with `keon_toolset_demos_cdn`. An empty value means GitLab only. The
 * filter can only pick the default host or the host set in wp-config.php.
 *
 * @since 2.6.2
 */
class Keon_Toolset_Demos_CDN {

    /** GitLab project ID of btdevs/bt-toolset-demos. */
    const GITLAB_PROJECT = 53725287;

    /** Raw file prefix of btdevs/bt-toolset-demos, as used inside the demo lists. */
    const GITLAB_RAW = 'https://gitlab.com/btdevs/bt-toolset-demos/-/raw/main/';

    /** Matches both raw URL forms found in the lists (`/-/raw/main/` and `/raw/main/`). */
    const GITLAB_RAW_PATTERN = '#^https?://gitlab\.com/btdevs/bt-toolset-demos/(?:-/)?raw/main/#i';

    /** Host of the default Pages copy. */
    const DEFAULT_HOST = 'bt-toolset-demos.pages.dev';

    /** Request arg that tells the pre_http_request handler not to fall back on its own. */
    const NO_FALLBACK_ARG = 'keon_toolset_no_fallback';

    /** Lists fetched during this request, keyed by path (null = failed). */
    private static $fetched = array();

    /** Set while the last list fetch from Pages worked; only then are demo file URLs pointed at Pages. */
    const HEALTH_TRANSIENT = 'keon_toolset_demos_cdn_ok';

    /** True while the fallback handler makes its own request. */
    private static $in_request = false;

    public static function init() {
        add_filter( 'pre_http_request', array( __CLASS__, 'pre_http_request' ), 10, 3 );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'screenshot_fallback_script' ) );
    }

    /**
     * Base URL of the Pages copy, without a trailing slash. Empty = GitLab only.
     *
     * @return string
     */
    public static function base() {
        $configured = self::clean_base( defined( 'KEON_TOOLSET_DEMOS_CDN' ) ? KEON_TOOLSET_DEMOS_CDN : '' );
        $filtered   = self::clean_base( apply_filters( 'keon_toolset_demos_cdn', $configured ) );
        if ( '' === $filtered ) {
            return ''; // GitLab only.
        }
        // The filter may switch the copy off or move it between the default host and the host
        // set in wp-config.php (KEON_TOOLSET_DEMOS_CDN). Any other host is ignored.
        $allowed = array( self::DEFAULT_HOST );
        if ( '' !== $configured ) {
            $allowed[] = strtolower( (string) wp_parse_url( $configured, PHP_URL_HOST ) );
        }
        if ( ! in_array( strtolower( (string) wp_parse_url( $filtered, PHP_URL_HOST ) ), $allowed, true ) ) {
            return $configured;
        }
        return $filtered;
    }

    /**
     * Sanitize a base URL: http(s), a host, no trailing slash. Anything else = ''.
     *
     * @param mixed $base Base URL.
     * @return string
     */
    private static function clean_base( $base ) {
        if ( ! is_string( $base ) ) {
            return '';
        }
        $base = untrailingslashit( esc_url_raw( trim( $base ), array( 'http', 'https' ) ) );
        // Syntax check only: wp_http_validate_url() would add a DNS lookup to every call.
        if ( '' === $base || ! wp_parse_url( $base, PHP_URL_HOST ) ) {
            return '';
        }
        return $base;
    }

    /**
     * Path of a demos-repo file inside the repo, from any URL that serves it: the Pages
     * copy, a GitLab raw URL (any branch) or the GitLab files API. '' for other URLs.
     *
     * Query strings, fragments, host case, percent-encoding and repeated or `.` segments
     * are normalised, so differently written URLs of the same file give the same path.
     *
     * @param string $url URL.
     * @return string
     */
    public static function repo_path( $url ) {
        if ( ! is_string( $url ) || '' === $url ) {
            return '';
        }
        $parts = wp_parse_url( trim( $url ) );
        if ( empty( $parts['host'] ) || empty( $parts['path'] ) ) {
            return '';
        }
        $host = strtolower( $parts['host'] );
        $path = $parts['path'];
        $file = '';

        $base = self::base();
        if ( '' !== $base && strtolower( (string) wp_parse_url( $base, PHP_URL_HOST ) ) === $host ) {
            $prefix = (string) wp_parse_url( $base, PHP_URL_PATH );
            if ( '' === $prefix || 0 === stripos( $path, $prefix . '/' ) ) {
                $file = substr( $path, strlen( $prefix ) );
            }
        } elseif ( 'gitlab.com' === $host || 'www.gitlab.com' === $host ) {
            if ( preg_match( '#^/btdevs/bt-toolset-demos/(?:-/)?raw/[^/]+/(.+)$#i', $path, $m ) ) {
                $file = $m[1];
            } elseif ( preg_match( '#^/api/v4/projects/(?:' . self::GITLAB_PROJECT . '|btdevs%2fbt-toolset-demos)/repository/files/([^/]+)(?:/raw)?$#i', $path, $m ) ) {
                $file = $m[1];
            }
        }
        if ( '' === $file ) {
            return '';
        }

        $file     = rawurldecode( $file );
        $segments = array();
        foreach ( explode( '/', str_replace( '\\', '/', $file ) ) as $segment ) {
            if ( '' === $segment || '.' === $segment ) {
                continue;
            }
            if ( '..' === $segment ) {
                return ''; // Never treat a path that climbs out as a repo file.
            }
            $segments[] = $segment;
        }
        return implode( '/', $segments );
    }

    /**
     * GitLab API URL for a file, in the same form the plugin has always used.
     *
     * @param string     $path    File path in the repo, e.g. bosa/v2/bosa-demo-list.json.
     * @param int|string $project GitLab project ID.
     * @param string     $ref     Branch.
     * @return string
     */
    public static function gitlab_api_url( $path, $project = self::GITLAB_PROJECT, $ref = 'main' ) {
        $file = str_replace( '.', '%2E', rawurlencode( ltrim( $path, '/' ) ) );
        return 'https://gitlab.com/api/v4/projects/' . rawurlencode( (string) $project ) . '/repository/files/' . $file . '?ref=' . rawurlencode( $ref );
    }

    /**
     * Fetch and decode a JSON list from the demos repo: Pages first, then the GitLab API.
     *
     * Accepts both the raw file (Pages) and the API's base64 envelope (GitLab).
     *
     * @param string $path File path in the repo.
     * @return array|null Decoded array, or null when both sources fail.
     */
    public static function fetch_json( $path ) {
        $path = ltrim( $path, '/' );
        if ( array_key_exists( $path, self::$fetched ) ) {
            return self::$fetched[ $path ];
        }

        $result = null;
        $base   = self::base();
        if ( '' !== $base ) {
            $result = self::request_json( $base . '/' . self::encode_path( $path ) );
            // Advanced Import checks each demo file URL with wp_http_validate_url() (a DNS lookup)
            // before it requests it, so a broken Pages host must never end up in the lists.
            if ( null !== $result ) {
                if ( ! get_transient( self::HEALTH_TRANSIENT ) ) {
                    set_transient( self::HEALTH_TRANSIENT, 1, DAY_IN_SECONDS );
                }
            } else {
                delete_transient( self::HEALTH_TRANSIENT );
            }
        }
        if ( null === $result ) {
            $result = self::request_json( self::gitlab_api_url( $path ) );
        }

        self::$fetched[ $path ] = $result;
        return $result;
    }

    /**
     * GET a URL and decode it as JSON. Unwraps the GitLab API envelope.
     *
     * @param string $url URL.
     * @return array|null
     */
    private static function request_json( $url ) {
        $response = wp_remote_get(
            $url,
            array(
                'timeout'             => 15,
                self::NO_FALLBACK_ARG => true,
            )
        );
        if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
            return null;
        }
        $data = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( ! is_array( $data ) ) {
            return null;
        }
        // GitLab API envelope: { "file_name": ..., "encoding": "base64", "content": ... }.
        if ( isset( $data['content'], $data['file_path'] ) && is_string( $data['content'] ) ) {
            $data = json_decode( base64_decode( $data['content'] ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- GitLab API returns file content as base64.
            if ( ! is_array( $data ) ) {
                return null;
            }
        }
        return $data;
    }

    /**
     * Encode each segment of a repo path for use in a URL.
     *
     * @param string $path Path.
     * @return string
     */
    private static function encode_path( $path ) {
        return implode( '/', array_map( 'rawurlencode', explode( '/', $path ) ) );
    }

    /**
     * GitLab raw URL of the demos repo → Pages URL. Other URLs are returned unchanged.
     *
     * @param string $url URL.
     * @return string
     */
    public static function to_cdn( $url ) {
        $base = self::base();
        if ( '' === $base || ! is_string( $url ) ) {
            return $url;
        }
        return preg_replace( self::GITLAB_RAW_PATTERN, $base . '/', $url );
    }

    /**
     * Pages URL → GitLab raw URL. Returns '' when the URL is not on Pages.
     *
     * @param string $url URL.
     * @return string
     */
    public static function to_gitlab( $url ) {
        $base = self::base();
        if ( '' === $base || ! is_string( $url ) || 0 !== stripos( $url, $base . '/' ) ) {
            return '';
        }
        $path = (string) wp_parse_url( substr( $url, strlen( $base ) + 1 ), PHP_URL_PATH );
        return '' === $path ? '' : self::GITLAB_RAW . ltrim( $path, '/' );
    }

    /**
     * Every form a demo file URL may take: as given, on Pages, on GitLab.
     *
     * @param string $url URL.
     * @return string[]
     */
    public static function url_variants( $url ) {
        $variants = array( $url, self::to_cdn( $url ) );
        $gitlab   = self::to_gitlab( $url );
        if ( '' !== $gitlab ) {
            $variants[] = $gitlab;
        }
        return array_values( array_unique( $variants ) );
    }

    /**
     * Point `template_url` and `screenshot_url` in a demo list at Pages, as long as
     * the last list fetch from Pages worked. Otherwise the list is left on GitLab.
     *
     * @param mixed $list Demo list (any depth).
     * @return mixed
     */
    public static function rewrite_list( $list ) {
        if ( ! is_array( $list ) || '' === self::base() || ! get_transient( self::HEALTH_TRANSIENT ) ) {
            return $list;
        }
        foreach ( $list as $key => $value ) {
            if ( 'template_url' === $key || 'screenshot_url' === $key ) {
                $list[ $key ] = self::rewrite_urls( $value );
            } elseif ( is_array( $value ) ) {
                $list[ $key ] = self::rewrite_list( $value );
            }
        }
        return $list;
    }

    private static function rewrite_urls( $value ) {
        if ( is_array( $value ) ) {
            return array_map( array( __CLASS__, 'rewrite_urls' ), $value );
        }
        return self::to_cdn( $value );
    }

    /**
     * Requests to a Pages file (Advanced Import downloading content.json, options.json, ...):
     * when Pages fails, answer from GitLab instead, so an import that works today keeps working.
     *
     * @param false|array|WP_Error $pre  Short-circuit value.
     * @param array                $args Request args.
     * @param string               $url  Request URL.
     * @return false|array|WP_Error
     */
    public static function pre_http_request( $pre, $args, $url ) {
        if ( false !== $pre || self::$in_request || ! empty( $args[ self::NO_FALLBACK_ARG ] ) ) {
            return $pre;
        }
        $gitlab = self::to_gitlab( $url );
        if ( '' === $gitlab ) {
            return $pre;
        }

        self::$in_request = true;
        $response         = wp_remote_request( $url, $args );
        if ( self::is_good_response( $response, $url, isset( $args['method'] ) && 'HEAD' === strtoupper( $args['method'] ) ) ) {
            self::$in_request = false;
            return $response;
        }
        $response         = wp_remote_request( $gitlab, self::fallback_args( $args ) );
        self::$in_request = false;
        return $response;
    }

    /**
     * Request args for the GitLab fallback: the same request, without cookies or
     * credentials that were meant for the Pages host.
     *
     * @param array $args Original request args.
     * @return array
     */
    private static function fallback_args( $args ) {
        unset( $args['cookies'] );
        if ( isset( $args['headers'] ) ) {
            if ( is_array( $args['headers'] ) ) {
                foreach ( array_keys( $args['headers'] ) as $name ) {
                    if ( in_array( strtolower( (string) $name ), array( 'authorization', 'proxy-authorization', 'cookie' ), true ) ) {
                        unset( $args['headers'][ $name ] );
                    }
                }
            } else {
                $args['headers'] = array(); // Raw header string: drop it rather than parse it.
            }
        }
        return $args;
    }

    /**
     * 200, a body, and for .json files valid JSON (catches an HTML page served with 200).
     *
     * @param array|WP_Error $response Response.
     * @param string         $url      Requested URL.
     * @param bool           $is_head  HEAD request (no body).
     * @return bool
     */
    private static function is_good_response( $response, $url, $is_head = false ) {
        if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
            return false;
        }
        if ( $is_head ) {
            // No body to check: the status and type are all a HEAD request gets.
            return 0 !== strpos( strtolower( (string) wp_remote_retrieve_header( $response, 'content-type' ) ), 'text/html' );
        }
        $body = wp_remote_retrieve_body( $response );
        if ( '' === $body ) {
            return false;
        }
        $path = (string) wp_parse_url( $url, PHP_URL_PATH );
        if ( '.json' === strtolower( substr( $path, -5 ) ) ) {
            json_decode( $body );
            return JSON_ERROR_NONE === json_last_error();
        }
        $type = strtolower( (string) wp_remote_retrieve_header( $response, 'content-type' ) );
        return 0 !== strpos( $type, 'text/html' );
    }

    /**
     * Screenshots are loaded by the browser: if a Pages image fails, retry it from GitLab.
     *
     * @param string $hook_suffix Admin page.
     */
    public static function screenshot_fallback_script( $hook_suffix ) {
        $base = self::base();
        if ( '' === $base || 'appearance_page_advanced-import' !== $hook_suffix ) {
            return;
        }
        // In the head, so the listener exists before the cards' images start loading.
        wp_register_script( 'keon-toolset-demos-cdn', false, array(), KEON_TOOLSET_VERSION, false );
        wp_enqueue_script( 'keon-toolset-demos-cdn' );
        wp_add_inline_script(
            'keon-toolset-demos-cdn',
            sprintf(
                '(function(c,g){document.addEventListener("error",function(e){var t=e.target;if(!t||t.tagName!=="IMG"||t.getAttribute("data-kt-fallback"))return;var s=t.getAttribute("src")||"";if(s.indexOf(c)!==0)return;t.setAttribute("data-kt-fallback","1");t.src=g+s.slice(c.length);},true);})(%s,%s);',
                wp_json_encode( $base . '/' ),
                wp_json_encode( self::GITLAB_RAW )
            )
        );
    }
}

Keon_Toolset_Demos_CDN::init();
