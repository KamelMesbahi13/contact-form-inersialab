<?php
/**
 * Plugin Name: InersiaLab Contact Form
 * Description: Premium two-column contact form shortcode [inersialab_contact] with AJAX email submission.
 * Version: 1.2.0
 * Author: InersiaLab
 * Author URI: https://inersialab.com
 * License: GPL2
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

// Register assets on scripts enqueue hook
add_action( 'wp_enqueue_scripts', 'inersialab_contact_enqueue_assets' );
function inersialab_contact_enqueue_assets() {
    wp_register_style( 
        'inersialab-contact-style', 
        plugins_url( 'css/style.css', __FILE__ ), 
        array(), 
        '1.2.0' 
    );
    wp_register_script( 
        'inersialab-contact-script', 
        plugins_url( 'js/script.js', __FILE__ ), 
        array(), 
        '1.1.1', 
        true 
    );
}

// Keep LiteSpeed Cache from delaying, combining, or stripping plugin CSS/JS and inline localization data
add_filter( 'style_loader_tag', 'inersialab_contact_no_optimize_style_tag', 10, 2 );
function inersialab_contact_no_optimize_style_tag( $tag, $handle ) {
    if ( 'inersialab-contact-style' === $handle && false === strpos( $tag, 'data-no-optimize' ) ) {
        $tag = str_replace( '<link ', '<link data-no-optimize="1" ', $tag );
    }
    return $tag;
}

add_filter( 'script_loader_tag', 'inersialab_contact_no_optimize_script_tag', 10, 2 );
function inersialab_contact_no_optimize_script_tag( $tag, $handle ) {
    if ( 'inersialab-contact-script' === $handle && false === strpos( $tag, 'data-no-optimize' ) ) {
        $tag = str_replace( '<script ', '<script data-no-optimize="1" ', $tag );
    }
    return $tag;
}

add_filter( 'wp_inline_script_attributes', 'inersialab_contact_no_optimize_inline_script' );
function inersialab_contact_no_optimize_inline_script( $attributes ) {
    if ( isset( $attributes['id'] ) && 0 === strpos( $attributes['id'], 'inersialab-contact-script' ) ) {
        $attributes['data-no-optimize'] = '1';
    }
    return $attributes;
}

// Shortcode implementation
add_shortcode( 'inersialab_contact', 'inersialab_contact_shortcode_handler' );
function inersialab_contact_shortcode_handler( $atts ) {
    // Parse shortcode attributes
    $atts = shortcode_atts( array(
        'show_map' => 'no',
    ), $atts, 'inersialab_contact' );

    $show_map = ( strtolower( $atts['show_map'] ) === 'yes' );

    // Enqueue registered styles and scripts
    wp_enqueue_style( 'inersialab-contact-style' );
    wp_enqueue_script( 'inersialab-contact-script' );

    // Detect if current page context is French based on url containing '/fr' (otherwise default to English)
    $uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
    $is_english = ! preg_match( '#(/fr/|/fr$|/fr\?)#', $uri );

    // Translation Dictionary — English (default) / French (/fr)
    $lang = array(
        'heading'     => $is_english ? 'Get in — touch with us' : 'Prenez — contact avec nous',
        'desc'        => $is_english ? 'We are here to help! Whether you have a question about our services, need help with your account, or want to share your feedback, our team is ready to assist you.' : "Nous sommes là pour vous aider ! Que vous ayez une question sur nos services, besoin d'aide avec votre compte ou que vous souhaitiez nous faire part de vos commentaires, notre équipe est prête à vous aider.",
        'email_lbl'   => $is_english ? 'Email:' : 'Email :',
        'phone_lbl'   => $is_english ? 'Phone:' : 'Téléphone :',
        'email_val'   => 'info@inersialab.com',
        'phone_val'   => '0559 21 22 22',
        'note'        => $is_english ? 'Available Sunday to Thursday, 9 AM - 5 PM' : 'Disponible du dimanche au jeudi, de 9h à 17h',
        'first_name'  => $is_english ? 'First Name' : 'Prénom',
        'first_placeholder' => $is_english ? 'Enter your first name...' : 'Entrez votre prénom...',
        'last_name'   => $is_english ? 'Last Name' : 'Nom',
        'last_placeholder'  => $is_english ? 'Enter your last name...' : 'Entrez votre nom...',
        'email'       => $is_english ? 'Email' : 'Email',
        'email_placeholder' => $is_english ? 'Enter your email address...' : 'Entrez votre adresse email...',
        'phone'       => $is_english ? 'Phone' : 'Téléphone',
        'phone_placeholder' => $is_english ? 'Enter your phone number...' : 'Entrez votre numéro de téléphone...',
        'service'     => $is_english ? 'Required Service' : 'Service requis',
        'service_placeholder' => $is_english ? '-- Choose a service --' : '-- Choisissez un service --',
        'message'     => $is_english ? 'How can we help you?' : 'Comment pouvons-nous vous aider ?',
        'msg_placeholder'   => $is_english ? 'Enter your message...' : 'Entrez votre message...',
        'send_msg'    => $is_english ? 'Send Message' : 'Envoyer',
    );

    // List of offered services
    $services_options = inersialab_contact_get_services( $is_english );

    // Pass AJAX URL, security nonce, and language strings to our JavaScript file
    wp_localize_script( 'inersialab-contact-script', 'inersialabContactData', array(
        'ajax_url' => admin_url( 'admin-ajax.php' ),
        'nonce'    => wp_create_nonce( 'inersialab_contact_nonce' ),
        'lang_code' => $is_english ? 'en' : 'fr',
        'messages' => array(
            'first_name_required' => $is_english ? 'First name is required.' : 'Le prénom est requis.',
            'first_name_invalid'  => $is_english ? 'Please enter a valid first name (at least 2 letters).' : 'Veuillez entrer un prénom valide (au moins 2 lettres).',
            'last_name_required'  => $is_english ? 'Last name is required.' : 'Le nom est requis.',
            'last_name_invalid'   => $is_english ? 'Please enter a valid last name (at least 2 letters).' : 'Veuillez entrer un nom valide (au moins 2 lettres).',
            'email_required'      => $is_english ? 'Email address is required.' : "L'adresse email est requise.",
            'email_invalid'       => $is_english ? 'Please enter a valid email address.' : 'Veuillez entrer une adresse email valide.',
            'phone_required'      => $is_english ? 'Phone number is required.' : 'Le numéro de téléphone est requis.',
            'phone_invalid'       => $is_english ? 'Please enter a valid phone number.' : 'Veuillez entrer un numéro de téléphone valide.',
            'service_required'    => $is_english ? 'Please select a service.' : 'Veuillez sélectionner un service.',
            'message_required'    => $is_english ? 'Message is required.' : 'Le message est requis.',
            'sending'             => $is_english ? 'Sending...' : 'Envoi...',
            'error_general'       => $is_english ? 'An error occurred. Please try again.' : 'Une erreur est survenue. Veuillez réessayer.',
            'error_conn'          => $is_english ? 'Unable to send the message due to a connection error. Please try again later.' : "Impossible d'envoyer le message en raison d'une erreur de connexion. Veuillez réessayer plus tard."
        )
    ) );

    ob_start();
    ?>
    <section class="inersialab-contact-section">
        <div class="inersialab-contact-container <?php echo $show_map ? 'inersialab-has-map' : ''; ?>">
            
            <!-- Left Side Column: Info and Heading -->
            <div class="inersialab-contact-left">
                <h2 class="inersialab-contact-heading"><?php echo wp_kses_post( $lang['heading'] ); ?></h2>
                <p class="inersialab-contact-desc">
                    <?php echo esc_html( $lang['desc'] ); ?>
                </p>
                
                <div class="inersialab-contact-info-list">
                    <div class="inersialab-info-item">
                        <div class="inersialab-info-text">
                            <span class="inersialab-info-label"><?php echo esc_html( $lang['email_lbl'] ); ?></span>
                            <a href="mailto:<?php echo esc_attr( $lang['email_val'] ); ?>" class="inersialab-info-value"><?php echo esc_html( $lang['email_val'] ); ?></a>
                        </div>
                    </div>
                    <div class="inersialab-info-item">
                        <div class="inersialab-info-text">
                            <span class="inersialab-info-label"><?php echo esc_html( $lang['phone_lbl'] ); ?></span>
                            <a href="tel:<?php echo esc_attr( str_replace( ' ', '', $lang['phone_val'] ) ); ?>" class="inersialab-info-value"><?php echo esc_html( $lang['phone_val'] ); ?></a>
                        </div>
                    </div>
                </div>
                
                <div class="inersialab-contact-note">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    <?php echo esc_html( $lang['note'] ); ?>
                </div>

                <?php if ( $show_map ) : ?>
                <!-- Google Maps Embed inside left column -->
                <div class="inersialab-map-wrapper">
                    <iframe 
                        title="InersiaLab Location Map"
                        src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3196.8388169288223!2d3.4590144!3d36.7504398!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x8473d4b5a5dc07ff%3A0xd608fa6d0553a078!2sInersiaLab!5e0!3m2!1sfr!2sdz!4v1783338502753!5m2!1sfr!2sdz" 
                        data-no-lazy="1"
                        allowfullscreen="" 
                        loading="eager" 
                        referrerpolicy="strict-origin-when-cross-origin">
                    </iframe>
                </div>
                <?php endif; ?>
            </div>

            <!-- Right Side Column: Form Card -->
            <div class="inersialab-contact-right">
                <div class="inersialab-contact-card">
                    <form id="inersialab-contact-form" method="post" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">
                        <!-- Nonce & Honeypot Fields -->
                        <?php wp_nonce_field( 'inersialab_contact_submit', 'inersialab_contact_nonce_field', false ); ?>
                        <input type="hidden" name="action" value="inersialab_send_contact">
                        <input type="hidden" name="lang" value="<?php echo $is_english ? 'en' : 'fr'; ?>">
                        <div style="display:none !important; position:absolute; left:-9999px;">
                            <label for="inersialab-website">Website</label>
                            <input type="text" name="website" id="inersialab-website" tabindex="-1" autocomplete="off">
                        </div>
                        
                        <!-- Side-by-side Row for Names -->
                        <div class="inersialab-form-row">
                            <div class="inersialab-form-group">
                                <label for="inersialab-first-name" class="inersialab-form-label"><?php echo esc_html( $lang['first_name'] ); ?></label>
                                <input type="text" name="first_name" id="inersialab-first-name" class="inersialab-form-control" placeholder="<?php echo esc_attr( $lang['first_placeholder'] ); ?>" maxlength="100" required>
                                <span class="inersialab-error-msg" id="err-first-name"></span>
                            </div>
                            <div class="inersialab-form-group">
                                <label for="inersialab-last-name" class="inersialab-form-label"><?php echo esc_html( $lang['last_name'] ); ?></label>
                                <input type="text" name="last_name" id="inersialab-last-name" class="inersialab-form-control" placeholder="<?php echo esc_attr( $lang['last_placeholder'] ); ?>" maxlength="100" required>
                                <span class="inersialab-error-msg" id="err-last-name"></span>
                            </div>
                        </div>
                        
                        <!-- Full-width Email field -->
                        <div class="inersialab-form-group">
                            <label for="inersialab-email" class="inersialab-form-label"><?php echo esc_html( $lang['email'] ); ?></label>
                            <input type="email" name="email" id="inersialab-email" class="inersialab-form-control" placeholder="<?php echo esc_attr( $lang['email_placeholder'] ); ?>" maxlength="254" required>
                            <span class="inersialab-error-msg" id="err-email"></span>
                        </div>

                        <!-- Full-width Phone field -->
                        <div class="inersialab-form-group">
                            <label for="inersialab-phone" class="inersialab-form-label"><?php echo esc_html( $lang['phone'] ); ?></label>
                            <input type="tel" name="phone" id="inersialab-phone" class="inersialab-form-control" placeholder="<?php echo esc_attr( $lang['phone_placeholder'] ); ?>" maxlength="30" required>
                            <span class="inersialab-error-msg" id="err-phone"></span>
                        </div>

                        <!-- Full-width Service dropdown field -->
                        <div class="inersialab-form-group">
                            <label for="inersialab-service" class="inersialab-form-label"><?php echo esc_html( $lang['service'] ); ?></label>
                            <select name="service" id="inersialab-service" class="inersialab-form-control select-field" required>
                                <option value="" disabled selected><?php echo esc_html( $lang['service_placeholder'] ); ?></option>
                                <?php foreach ( $services_options as $key => $label ) : ?>
                                    <option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <span class="inersialab-error-msg" id="err-service"></span>
                        </div>
                        
                        <!-- Full-width Message Textarea -->
                        <div class="inersialab-form-group">
                            <label for="inersialab-message" class="inersialab-form-label"><?php echo esc_html( $lang['message'] ); ?></label>
                            <textarea name="message" id="inersialab-message" class="inersialab-form-control text-area" placeholder="<?php echo esc_attr( $lang['msg_placeholder'] ); ?>" maxlength="5000" required></textarea>
                            <span class="inersialab-error-msg" id="err-message"></span>
                        </div>
                        
                        <!-- Form Submission Action Row -->
                        <div class="inersialab-form-submit-row">
                            <button type="submit" class="inersialab-btn-submit" id="inersialab-submit-btn">
                                <span class="inersialab-btn-text"><?php echo esc_html( $lang['send_msg'] ); ?></span>
                            </button>
                        </div>
                        
                        <!-- AJAX Response Indicator / Messages -->
                        <div class="inersialab-form-response" id="inersialab-form-response" role="status" aria-live="polite"></div>
                        
                    </form>
                </div>
            </div>
            
        </div>
    </section>
    <?php
    return ob_get_clean();
}

/**
 * Return the plugin's allowed service keys and localized labels.
 */
function inersialab_contact_get_services( $is_english = true ) {
    return $is_english ? array(
        'business_strategy'    => 'Business Strategy',
        'brand_creation'       => 'Brand Creation',
        'digital_marketing'    => 'Digital Marketing',
        'business_development' => 'Business Development',
        'ai_automation'        => 'AI & Automation',
        'web_software'         => 'Websites & Software',
        'videography_ugc'      => 'Videography & UGC',
    ) : array(
        'business_strategy'    => 'Stratégie business',
        'brand_creation'       => 'Création de marque',
        'digital_marketing'    => 'Marketing digital',
        'business_development' => 'Business Development',
        'ai_automation'        => 'IA & Automatisation',
        'web_software'         => 'Sites web & Logiciels',
        'videography_ugc'      => 'Vidéographie & UGC',
    );
}

/**
 * Strip characters commonly abused for email header injection.
 */
function inersialab_contact_strip_header_chars( $value ) {
    return str_replace( array( "\r", "\n", "\0", '<', '>', '"' ), '', (string) $value );
}

/**
 * Truncate a UTF-8 string safely using mb_substr when available.
 */
function inersialab_contact_cap_length( $value, $max_length ) {
    if ( function_exists( 'mb_substr' ) ) {
        return mb_substr( (string) $value, 0, $max_length, 'UTF-8' );
    }
    return substr( (string) $value, 0, $max_length );
}

// Process AJAX submissions
add_action( 'wp_ajax_inersialab_send_contact', 'inersialab_send_contact_ajax_handler' );
add_action( 'wp_ajax_nopriv_inersialab_send_contact', 'inersialab_send_contact_ajax_handler' );

function inersialab_send_contact_ajax_handler() {
    // 1. Context & Request checks
    if ( ! wp_doing_ajax() ) {
        exit;
    }
    if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || $_SERVER['REQUEST_METHOD'] !== 'POST' ) {
        exit;
    }

    // Fetch language code to dynamically translate responses
    $lang_code = isset( $_POST['lang'] ) ? sanitize_text_field( wp_unslash( $_POST['lang'] ) ) : 'en';
    $lang_code = inersialab_contact_cap_length( $lang_code, 10 );
    $is_english = ( $lang_code !== 'fr' );
    $expired_msg = $is_english ? 'Your session has expired. Please reload the page and try again.' : 'Votre session a expiré. Veuillez recharger la page et réessayer.';

    // 2. CSRF Referer Verification
    $referer  = wp_get_referer();
    $home_url = home_url();
    if ( ! $referer || ( strpos( $referer, trailingslashit( $home_url ) ) !== 0 && $referer !== untrailingslashit( $home_url ) ) ) {
        wp_send_json_error( array( 'message' => $expired_msg ), 403 );
    }

    // 3. Nonce Verification
    $nonce = isset( $_POST['inersialab_contact_nonce_field'] ) ? sanitize_text_field( wp_unslash( $_POST['inersialab_contact_nonce_field'] ) ) : '';
    if ( ! wp_verify_nonce( $nonce, 'inersialab_contact_submit' ) ) {
        wp_send_json_error( array( 'message' => $expired_msg ), 403 );
    }

    // 4. Honeypot Check (must be strictly empty)
    $honeypot = isset( $_POST['website'] ) ? (string) wp_unslash( $_POST['website'] ) : '';
    if ( $honeypot !== '' ) {
        $msg = $is_english ? 'Your submission could not be processed.' : "Votre demande n'a pas pu être traitée.";
        wp_send_json_error( array( 'message' => $msg ), 400 );
    }

    // 5. Bot Speed Trap (reject submissions faster than 1200ms)
    $elapsed_raw = isset( $_POST['elapsed_ms'] ) ? sanitize_text_field( wp_unslash( $_POST['elapsed_ms'] ) ) : '';
    if ( ! is_numeric( $elapsed_raw ) || (int) $elapsed_raw < 1200 ) {
        $msg = $is_english ? 'Please wait a moment before submitting the form.' : "Veuillez patienter un instant avant d'envoyer le formulaire.";
        wp_send_json_error( array( 'message' => $msg ), 400 );
    }

    // 6. Per-IP Rate Limiting (5 requests per 10 minutes via WordPress Transients)
    // REMOTE_ADDR only: X-Forwarded-For is client-controlled and would let bots bypass the limit.
    $raw_ip = isset( $_SERVER['REMOTE_ADDR'] ) ? wp_unslash( $_SERVER['REMOTE_ADDR'] ) : '';
    $ip     = filter_var( $raw_ip, FILTER_VALIDATE_IP );
    if ( ! $ip ) {
        $ip = '0.0.0.0';
    }

    $rate_key     = 'il_ct_rl_' . md5( $ip );
    $submit_count = (int) get_transient( $rate_key );
    if ( $submit_count >= 5 ) {
        $limit_msg = $is_english ? 'Too many attempts. Please try again in 10 minutes.' : 'Trop de tentatives. Veuillez réessayer dans 10 minutes.';
        wp_send_json_error( array( 'message' => $limit_msg ), 429 );
    }
    set_transient( $rate_key, $submit_count + 1, 10 * MINUTE_IN_SECONDS );

    // 7. Fetch, unslash, sanitize, and enforce server-side mb_substr caps
    $first_name = isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['first_name'] ) ) : '';
    $last_name  = isset( $_POST['last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['last_name'] ) ) : '';
    $email      = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
    $phone      = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
    $service    = isset( $_POST['service'] ) ? sanitize_text_field( wp_unslash( $_POST['service'] ) ) : '';
    $message    = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';

    $first_name = inersialab_contact_cap_length( $first_name, 100 );
    $last_name  = inersialab_contact_cap_length( $last_name, 100 );
    $email      = inersialab_contact_cap_length( $email, 254 );
    $phone      = inersialab_contact_cap_length( $phone, 30 );
    $service    = inersialab_contact_cap_length( $service, 100 );
    $message    = inersialab_contact_cap_length( $message, 5000 );

    // Phone: strip everything except digits, +, spaces, -, () using preg_replace
    $phone = preg_replace( '/[^0-9+\s\-()]/', '', $phone );

    // 8. Required Fields Enforcement
    if ( empty( $first_name ) || empty( $last_name ) || empty( $email ) || empty( $phone ) || empty( $service ) || empty( $message ) ) {
        $msg = $is_english ? 'All fields are required.' : 'Tous les champs sont requis.';
        wp_send_json_error( array( 'message' => $msg ) );
    }

    // Name validation (minimum 2 letters/accents/spaces/hyphens/apostrophes)
    if ( ! preg_match( '/^[\p{L}\s\-\']{2,}$/u', $first_name ) ) {
        $msg = $is_english ? 'Invalid first name (must contain at least 2 letters).' : 'Le prénom est invalide (doit contenir au moins 2 lettres).';
        wp_send_json_error( array( 'message' => $msg ) );
    }
    if ( ! preg_match( '/^[\p{L}\s\-\']{2,}$/u', $last_name ) ) {
        $msg = $is_english ? 'Invalid last name (must contain at least 2 letters).' : 'Le nom est invalide (doit contenir au moins 2 lettres).';
        wp_send_json_error( array( 'message' => $msg ) );
    }

    // Email check
    if ( ! is_email( $email ) ) {
        $msg = $is_english ? 'Please enter a valid email address.' : "L'adresse email n'est pas valide.";
        wp_send_json_error( array( 'message' => $msg ) );
    }

    // 9. 60-Second Duplicate Email Burst Guard
    $dup_key = 'il_ct_dup_' . md5( strtolower( $email ) );
    if ( false !== get_transient( $dup_key ) ) {
        $dup_msg = $is_english ? 'Your message was already sent recently. Please wait a minute before trying again.' : 'Votre message a déjà été envoyé récemment. Veuillez patienter une minute avant de réessayer.';
        wp_send_json_error( array( 'message' => $dup_msg ), 429 );
    }

    // Phone check (same rule as the JS: at least 6 digits)
    if ( strlen( preg_replace( '/[^0-9]/', '', $phone ) ) < 6 ) {
        $msg = $is_english ? 'Please enter a valid phone number.' : 'Veuillez entrer un numéro de téléphone valide.';
        wp_send_json_error( array( 'message' => $msg ) );
    }

    // 10. Service Allowlist Validation (exact allowed service keys or labels)
    $services_en = inersialab_contact_get_services( true );
    $services_fr = inersialab_contact_get_services( false );

    if ( array_key_exists( $service, $services_en ) ) {
        $service_label = $services_en[ $service ];
    } elseif ( false !== ( $matched_key = array_search( $service, $services_en, true ) ) ) {
        $service_label = $services_en[ $matched_key ];
    } elseif ( false !== ( $matched_key = array_search( $service, $services_fr, true ) ) ) {
        $service_label = $services_en[ $matched_key ];
    } else {
        $msg = $is_english ? 'The selected service is invalid.' : 'Le service sélectionné est invalide.';
        wp_send_json_error( array( 'message' => $msg ) );
    }

    // 11. Construct Email Parameters securely (header-injection hardened)
    $to               = 'info@inersialab.com';
    $subject          = trim( inersialab_contact_strip_header_chars( 'New Contact Message from InersiaLab Website' ) );
    $safe_sender_name = trim( inersialab_contact_strip_header_chars( $first_name . ' ' . $last_name ) );
    $safe_reply_email = trim( inersialab_contact_strip_header_chars( $email ) );

    if ( ! is_email( $safe_reply_email ) ) {
        $msg = $is_english ? 'Please enter a valid email address.' : "L'adresse email n'est pas valide.";
        wp_send_json_error( array( 'message' => $msg ) );
    }

    $headers = array( 'Content-Type: text/html; charset=UTF-8' );
    // Visitor address is used for replies only; From stays the site's default (own domain).
    if ( $safe_sender_name !== '' ) {
        $headers[] = 'Reply-To: ' . $safe_sender_name . ' <' . $safe_reply_email . '>';
    } else {
        $headers[] = 'Reply-To: ' . $safe_reply_email;
    }

    // Email HTML Template (all rendered outputs escaped)
    $body  = '<html><body style="font-family: Arial, sans-serif; line-height: 1.6; color: #1a2550;">';
    $body .= '<div style="max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #f0f2f8; border-radius: 8px; background-color: #ffffff;">';
    $body .= '<h2 style="color: #FF6B35; border-bottom: 2px solid #f0f2f8; padding-bottom: 10px; margin-top: 0;">New Contact Form Submission</h2>';
    $body .= '<p><strong>First Name:</strong> ' . esc_html( $first_name ) . '</p>';
    $body .= '<p><strong>Last Name:</strong> ' . esc_html( $last_name ) . '</p>';
    $body .= '<p><strong>Email Address:</strong> <a href="mailto:' . esc_attr( $safe_reply_email ) . '" style="color: #FF6B35; text-decoration: none;">' . esc_html( $safe_reply_email ) . '</a></p>';
    $body .= '<p><strong>Phone Number:</strong> ' . esc_html( $phone ) . '</p>';
    $body .= '<p><strong>Service Requested:</strong> ' . esc_html( $service_label ) . '</p>';
    $body .= '<p><strong>Message:</strong></p>';
    $body .= '<div style="background-color: #f0f2f8; padding: 15px; border-radius: 6px; white-space: pre-wrap; font-style: italic; color: #333333;">' . nl2br( esc_html( $message ) ) . '</div>';
    $body .= '</div></body></html>';

    // 12. Send using built-in wp_mail()
    $mail_sent = wp_mail( $to, $subject, $body, $headers );

    if ( $mail_sent ) {
        set_transient( $dup_key, 1, 60 );
        $msg = $is_english ? 'Your message has been sent! We will get back to you soon.' : "Votre message a été envoyé ! Nous vous répondrons bientôt.";
        wp_send_json_success( array( 'message' => $msg ) );
    } else {
        $msg = $is_english ? 'An error occurred while sending the email. Please try again later.' : "Une erreur est survenue lors de l'envoi de l'email. Veuillez réessayer plus tard.";
        wp_send_json_error( array( 'message' => $msg ) );
    }
}

// Fresh nonce for pages served from LiteSpeed cache (the nonce printed in cached HTML expires after 12-24h)
add_action( 'wp_ajax_inersialab_contact_get_nonce', 'inersialab_contact_get_nonce_ajax_handler' );
add_action( 'wp_ajax_nopriv_inersialab_contact_get_nonce', 'inersialab_contact_get_nonce_ajax_handler' );

function inersialab_contact_get_nonce_ajax_handler() {
    if ( ! wp_doing_ajax() ) {
        exit;
    }
    nocache_headers();
    wp_send_json_success( array( 'nonce' => wp_create_nonce( 'inersialab_contact_submit' ) ) );
}
