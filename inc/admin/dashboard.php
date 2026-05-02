<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if (!class_exists('WCJSONPoster_AdminDashboard')) {

    class WCJSONPoster_AdminDashboard {

		public function optionsIndexPage(){

			$WPJSONPosterEnableStatus = (get_option('WPJSONPosterEnableStatus')=='on') ? "checked" : "";
			$WPJSONPosterPasswordProtected = (get_option('WPJSONPosterPasswordProtected')=='on') ? "checked" : "";
			$WPJSONPosterPassword = get_option('WPJSONPosterPassword');

            // AI Settings
            $WPJSONPoster_OpenAI_Key = get_option('WPJSONPoster_OpenAI_Key');
            $WPJSONPoster_AI_Model = get_option('WPJSONPoster_AI_Model', 'gpt-3.5-turbo');
            $WPJSONPoster_AI_Prompt = get_option('WPJSONPoster_AI_Prompt');

			?>

			<div class="wrap">

				<h2><?php _e( 'JSON Poster for WooCommerce Options', 'wcjsonposter'); ?></h2>

				<?php settings_errors("wpfc-notice"); ?>

				<div class="tabGroup">
					<?php

						$tabs = array(
                            array( "id"=>"wptl-options", "title" => __("Settings", "wcjsonposter" )),
                            array( "id"=>"wptl-ai", "title" => __("AI Assistant", "wcjsonposter" )),
                            array( "id"=>"wptl-logs", "title" => __("Activity Logs", "wcjsonposter" ))
                        );

						foreach ($tabs as $key => $value) {
							$checked = "";

							if ( $value["id"] == "wptl-options" ) {
								$checked = 'checked="checked"';
							}

							echo '<input '.esc_html($checked).' type="radio" id="'.esc_html($value["id"]).'" name="tabGroup1" style="display:none;">'."\n";
							echo '<label for="'.esc_html($value["id"]).'">'.esc_html($value["title"]).'</label>'."\n";
						}
					?>
				    <br>
				    <div class="tab1" style="padding-left:10px;">
						<form method="post" action="options.php">
							<?php settings_fields('wcjsonposter_settings_group'); ?>
							<?php wp_nonce_field('wcjsonposter_settings_group-options'); ?>

							<input type="hidden" value="options" name="wcjsonposter">

							<div class="questionCon">
								<div class="question"><?php _e('Status ', 'wcjsonposter'); ?></div>
								<div class="inputCon">
									<input type="checkbox" <?php echo esc_attr($WPJSONPosterEnableStatus); ?> id="WPJSONPosterEnableStatus" name="WPJSONPosterEnableStatus">
								</div>
							</div>

							<div class="questionCon">
								<div class="question"><?php _e('Password protected', 'wcjsonposter'); ?></div>
								<div class="inputCon">
									<input type="checkbox" <?php echo esc_attr($WPJSONPosterPasswordProtected); ?> id="WPJSONPosterPasswordProtected" name="WPJSONPosterPasswordProtected">
								</div>
							</div>

                            <div class="questionCon">
								<div class="question"><?php _e('Password', 'wcjsonposter'); ?></div>
								<div class="inputCon">
									<input type="password" id="WPJSONPosterPassword" name="WPJSONPosterPassword" maxlength="30" placeholder="max 30 characters password!" value="<?php echo esc_attr($WPJSONPosterPassword); ?>">
								</div>
							</div>

							<div class="questionCon">
								<div class="question"><?php _e('Token', 'wcjsonposter'); ?></div>
								<label><?php echo esc_html(md5($WPJSONPosterPassword)); ?></label>
							</div>

							<div class="questionCon">
								<div class="question"><?php _e('API Path', 'wcjsonposter'); ?></div>
								<label>
								<?php if ($WPJSONPosterEnableStatus == 'checked') {
									echo esc_url(get_site_url() . '/index.php/wp-json/' . WCJSONPOSTER_SLUG . '/add-variable-products');
								} else {
									_e('Disabled!', 'wcjsonposter');
								}
								?>
								</label>
							</div>

							<div class="questionCon qsubmit">
								<div class="submit" style="float: none !important;"><input type="submit" value="Submit" class="button-primary"></div>
							</div>

						</form>
				    </div>

				    <div class="tab2" style="padding-left:10px;">
						<form method="post" action="options.php">
							<?php settings_fields('wcjsonposter_settings_group'); ?>
							<?php wp_nonce_field('wcjsonposter_settings_group-options'); ?>

							<div class="questionCon">
								<div class="question"><?php _e('OpenAI API Key', 'wcjsonposter'); ?></div>
								<div class="inputCon">
									<input type="password" id="WPJSONPoster_OpenAI_Key" name="WPJSONPoster_OpenAI_Key" value="<?php echo esc_attr($WPJSONPoster_OpenAI_Key); ?>" style="width:300px;">
								</div>
							</div>

							<div class="questionCon">
								<div class="question"><?php _e('Model', 'wcjsonposter'); ?></div>
								<div class="inputCon">
									<select name="WPJSONPoster_AI_Model" id="WPJSONPoster_AI_Model">
                                        <option value="gpt-4o" <?php selected($WPJSONPoster_AI_Model, 'gpt-4o'); ?>>GPT-4o (Recommended)</option>
                                        <option value="gpt-4-turbo" <?php selected($WPJSONPoster_AI_Model, 'gpt-4-turbo'); ?>>GPT-4 Turbo</option>
                                        <option value="gpt-3.5-turbo" <?php selected($WPJSONPoster_AI_Model, 'gpt-3.5-turbo'); ?>>GPT-3.5 Turbo</option>
                                    </select>
								</div>
							</div>

                            <div class="questionCon">
								<div class="question"><?php _e('AI Prompt', 'wcjsonposter'); ?></div>
								<div class="inputCon">
									<textarea name="WPJSONPoster_AI_Prompt" id="WPJSONPoster_AI_Prompt" rows="4" style="width:400px;"><?php echo esc_textarea($WPJSONPoster_AI_Prompt); ?></textarea>
                                    <p class="description"><?php _e('Instructions for the AI. Use placeholders like {title} or {specs}.', 'wcjsonposter'); ?></p>
								</div>
							</div>

							<div class="questionCon qsubmit">
								<div class="submit" style="float: none !important;"><input type="submit" value="Save AI Settings" class="button-primary"></div>
							</div>
						</form>
				    </div>

                    <div class="tab3" style="padding-left:10px;">
                        <h3 style="padding-left:10px;"><?php _e('Recent Activity Logs', 'wcjsonposter'); ?></h3>
                        <div style="padding: 10px 20px;">
                            <table class="wp-list-table widefat fixed striped">
                                <thead>
                                    <tr>
                                        <th style="width:150px;"><?php _e('Time', 'wcjsonposter'); ?></th>
                                        <th style="width:80px;"><?php _e('Status', 'wcjsonposter'); ?></th>
                                        <th style="width:120px;"><?php _e('SKU', 'wcjsonposter'); ?></th>
                                        <th><?php _e('Message', 'wcjsonposter'); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    global $wpdb;
                                    $table_name = $wpdb->prefix . 'wc_jsonposter_logs';
                                    $logs = $wpdb->get_results("SELECT * FROM $table_name ORDER BY time DESC LIMIT 20");

                                    if ($logs) {
                                        foreach ($logs as $log) {
                                            $color = ($log->status == 'success') ? '#4F8A10' : '#D8000C';
                                            echo '<tr>';
                                            echo '<td>' . esc_html($log->time) . '</td>';
                                            echo '<td><span style="color:' . $color . ';font-weight:bold;">' . strtoupper(esc_html($log->status)) . '</span></td>';
                                            echo '<td>' . esc_html($log->sku) . '</td>';
                                            echo '<td>' . esc_html($log->message) . '</td>';
                                            echo '</tr>';
                                        }
                                    } else {
                                        echo '<tr><td colspan="4">' . __('No logs found.', 'wcjsonposter') . '</td></tr>';
                                    }
                                    ?>
                                </tbody>
                            </table>

                            <form method="post" action="options.php" style="margin-top:20px;">
                                <?php settings_fields('wcjsonposter_settings_group'); ?>
                                <?php wp_nonce_field('wcjsonposter_settings_group-options'); ?>
                                <input type="hidden" name="wcjsonposter_clear_logs" value="1">
                                <input type="submit" class="button button-secondary" value="<?php _e('Clear Activity Logs', 'wcjsonposter'); ?>" onclick="return confirm('Are you sure you want to clear all logs?');">
                            </form>
                        </div>
                    </div>

			</div>

			<?php
		}

    }

}