<?php
/**
 * Admin Dashboard implementation
 */
class ILM_Sponsorship_Manager_Dashboard {

	public function render() {
		$metrics  = $this->get_metrics();
		$alerts   = $this->get_alerts();
		$sponsors = $this->get_top_sponsors();
		$logs     = $this->get_recent_logs();

		?>
		<div class="wrap ilm-dashboard-wrap">
			<h1><?php esc_html_e( 'ILM Sponsorship Dashboard', 'ilm-sponsorship-manager' ); ?></h1>
			<p><?php esc_html_e( 'Overview and statistics of your sponsorship program.', 'ilm-sponsorship-manager' ); ?></p>
			
			<style>
				.ilm-dashboard-wrap { margin-top: 20px; }
				.ilm-metric-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
				.ilm-card { background: #fff; border: 1px solid #ccd0d4; border-radius: 4px; padding: 20px; box-shadow: 0 1px 1px rgba(0,0,0,.04); }
				.ilm-card h3 { margin: 0 0 10px 0; font-size: 14px; color: #646970; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
				.ilm-card .ilm-val-primary { font-size: 28px; font-weight: 600; color: #1d2327; margin-bottom: 5px; line-height: 1.2; }
				.ilm-card .ilm-val-secondary { font-size: 14px; color: #2271b1; font-weight: 500; }
				.ilm-alerts { margin-bottom: 30px; }
				.ilm-alert { background: #fff8e5; border-left: 4px solid #f0b849; padding: 12px 15px; margin-bottom: 10px; box-shadow: 0 1px 1px rgba(0,0,0,.04); }
				.ilm-alert.ilm-alert-danger { background: #fcf0f1; border-left-color: #d63638; }
				
				.ilm-dashboard-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
				@media (max-width: 782px) {
					.ilm-dashboard-grid { grid-template-columns: 1fr; }
				}
				.ilm-panel { background: #fff; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04); }
				.ilm-panel-header { padding: 15px 20px; border-bottom: 1px solid #f0f0f1; margin: 0; font-size: 14px; font-weight: 600; }
				.ilm-panel-body { padding: 0; }
				.ilm-table { width: 100%; border-collapse: collapse; }
				.ilm-table th, .ilm-table td { padding: 12px 20px; text-align: left; border-bottom: 1px solid #f0f0f1; }
				.ilm-table th { background: #f9f9f9; color: #2c3338; font-weight: 500; }
				.ilm-table tr:last-child td { border-bottom: none; }
				
				.ilm-log-list { margin: 0; padding: 0; list-style: none; }
				.ilm-log-item { padding: 12px 20px; border-bottom: 1px solid #f0f0f1; display: flex; gap: 15px; }
				.ilm-log-item:last-child { border-bottom: none; }
				.ilm-log-time { color: #8c8f94; font-size: 12px; white-space: nowrap; width: 120px; flex-shrink: 0; }
				.ilm-log-msg { color: #3c434a; font-size: 13px; }
				.ilm-log-context { color: #8c8f94; font-size: 12px; margin-top: 4px; }
			</style>

			<?php if ( ! empty( $alerts ) ) : ?>
				<div class="ilm-alerts">
					<?php foreach ( $alerts as $alert ) : 
						$is_danger = strpos($alert, 'Warning:') !== false || strpos($alert, 'Refund') !== false;
					?>
						<div class="ilm-alert <?php echo $is_danger ? 'ilm-alert-danger' : ''; ?>">
							<?php echo wp_kses_post( $alert ); ?>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<div class="ilm-metric-cards">
				<div class="ilm-card">
					<h3>💰 Total Funds Collected</h3>
					<div class="ilm-val-primary"><?php echo wc_price( $metrics['total_funds'] ); ?></div>
					<div class="ilm-val-secondary"><?php echo number_format_i18n( $metrics['total_donated_units'] ); ?> Units Donated</div>
				</div>
				<div class="ilm-card">
					<h3>🎁 Total Distributed</h3>
					<div class="ilm-val-primary"><?php echo number_format_i18n( $metrics['total_distributed_units'] ); ?> Units</div>
					<div class="ilm-val-secondary">Est: <?php echo wc_price( $metrics['total_distributed_budget'] ); ?></div>
				</div>
				<div class="ilm-card">
					<h3>⏳ Available Quota</h3>
					<div class="ilm-val-primary"><?php echo number_format_i18n( $metrics['total_available_units'] ); ?> Units</div>
					<div class="ilm-val-secondary">Est: <?php echo wc_price( $metrics['total_available_budget'] ); ?></div>
				</div>
				<div class="ilm-card">
					<h3>🔔 Pending Requests</h3>
					<div class="ilm-val-primary"><?php echo number_format_i18n( $metrics['total_pending_units'] ); ?> Units</div>
					<div class="ilm-val-secondary">Est: <?php echo wc_price( $metrics['total_pending_budget'] ); ?></div>
				</div>
			</div>

			<div class="ilm-dashboard-grid">
				
				<!-- Top Sponsors Panel -->
				<div class="ilm-panel">
					<h2 class="ilm-panel-header">🏆 Top Sponsors</h2>
					<div class="ilm-panel-body">
						<?php if ( empty( $sponsors ) ) : ?>
							<p style="padding: 20px; margin: 0; color: #8c8f94;">No sponsors found.</p>
						<?php else : ?>
							<table class="ilm-table">
								<thead>
									<tr>
										<th>Sponsor</th>
										<th>Total Units</th>
										<th>Total Funds</th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ( $sponsors as $sponsor ) : ?>
										<tr>
											<td>
												<strong>
												<?php 
													if ( $sponsor->sponsor_user_id > 0 ) {
														$user = get_userdata( $sponsor->sponsor_user_id );
														echo $user ? esc_html( $user->display_name ) : 'User #' . esc_html( $sponsor->sponsor_user_id );
													} else {
														echo 'Guest';
													}
												?>
												</strong>
											</td>
											<td><?php echo number_format_i18n( $sponsor->total_units ); ?></td>
											<td><?php echo wc_price( $sponsor->total_amount ); ?></td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						<?php endif; ?>
					</div>
				</div>

				<!-- Recent Activity Panel -->
				<div class="ilm-panel">
					<h2 class="ilm-panel-header">⚡ Recent Activity</h2>
					<div class="ilm-panel-body">
						<?php if ( empty( $logs ) ) : ?>
							<p style="padding: 20px; margin: 0; color: #8c8f94;">No recent activity recorded.</p>
						<?php else : ?>
							<ul class="ilm-log-list">
								<?php foreach ( $logs as $log ) : ?>
									<li class="ilm-log-item">
										<div class="ilm-log-time" title="<?php echo esc_attr( $log->created_at ); ?>">
											<?php 
												$time_diff = human_time_diff( strtotime( $log->created_at ), current_time( 'timestamp' ) );
												/* translators: %s: human-readable time difference */
												echo sprintf( __( '%s ago', 'ilm-sponsorship-manager' ), $time_diff );
											?>
										</div>
										<div class="ilm-log-msg-wrap">
											<?php 
												$msg = ucfirst( str_replace( '_', ' ', $log->action ) ) . ' on ' . ucfirst( $log->object_type ) . ' #' . $log->object_id;
												$context = '';
												if ( $log->old_value || $log->new_value ) {
													$context = 'Changes recorded.';
												}
											?>
											<div class="ilm-log-msg"><?php echo esc_html( $msg ); ?></div>
											<?php if ( ! empty( $context ) ) : ?>
												<div class="ilm-log-context"><?php echo esc_html( $context ); ?></div>
											<?php endif; ?>
										</div>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</div>
				</div>

			</div>
		</div>
		<?php
	}

	private function get_metrics() {
		global $wpdb;
		$table_contributions = $wpdb->prefix . 'ilm_sponsorship_contributions';
		$table_requests      = $wpdb->prefix . 'ilm_sponsorship_requests';
		
		$query = "
			SELECT 
				SUM(amount) as total_funds,
				SUM(quantity) as total_donated_units,
				SUM(allocated_quantity) as total_distributed_units,
				SUM(available_quantity) as total_available_units,
				SUM(allocated_quantity * (amount / quantity)) as total_distributed_budget,
				SUM(available_quantity * (amount / quantity)) as total_available_budget
			FROM {$table_contributions}
		";
		$contrib_data = $wpdb->get_row($query);
		
		$pending_query = "
			SELECT target_id, SUM(requested_quantity) as total_pending_units
			FROM {$table_requests}
			WHERE status IN ('pending', 'under_review')
			GROUP BY target_id
		";
		$pending_requests = $wpdb->get_results($pending_query);
		
		$total_pending_units = 0;
		$total_pending_budget = 0;
		
		if ( function_exists('wc_get_product') ) {
			foreach ( $pending_requests as $req ) {
				$total_pending_units += $req->total_pending_units;
				$product = wc_get_product( $req->target_id );
				if ( $product ) {
					$price = $product->get_price();
					$total_pending_budget += ( $req->total_pending_units * floatval($price) );
				}
			}
		}
		
		return array(
			'total_funds'              => $contrib_data->total_funds ?: 0,
			'total_donated_units'      => $contrib_data->total_donated_units ?: 0,
			'total_distributed_units'  => $contrib_data->total_distributed_units ?: 0,
			'total_distributed_budget' => $contrib_data->total_distributed_budget ?: 0,
			'total_available_units'    => $contrib_data->total_available_units ?: 0,
			'total_available_budget'   => $contrib_data->total_available_budget ?: 0,
			'total_pending_units'      => $total_pending_units,
			'total_pending_budget'     => $total_pending_budget,
		);
	}
	
	private function get_alerts() {
		global $wpdb;
		$alerts = array();
		
		// 1. Pending > 3 days
		$table_requests = $wpdb->prefix . 'ilm_sponsorship_requests';
		$old_pending = $wpdb->get_var("
			SELECT COUNT(*) FROM {$table_requests} 
			WHERE status IN ('pending', 'under_review') 
			AND created_at < DATE_SUB(NOW(), INTERVAL 3 DAY)
		");
		if ( $old_pending > 0 ) {
			$alerts[] = sprintf( __( '<strong>%d Requests</strong> have been pending for more than 3 days. Please review them promptly.', 'ilm-sponsorship-manager' ), $old_pending );
		}
		
		// 2. Pending Requests but 0 Quota
		$table_contributions = $wpdb->prefix . 'ilm_sponsorship_contributions';
		$no_quota_targets = $wpdb->get_results("
			SELECT r.target_id, SUM(r.requested_quantity) as total_req
			FROM {$table_requests} r
			WHERE r.status IN ('pending', 'under_review')
			GROUP BY r.target_id
		");
		foreach ( $no_quota_targets as $t ) {
			$available = $wpdb->get_var($wpdb->prepare("SELECT SUM(available_quantity) FROM {$table_contributions} WHERE target_id = %d", $t->target_id));
			if ( ! $available || $available < $t->total_req ) {
				$title = get_the_title( $t->target_id ) ?: 'ID ' . $t->target_id;
				$alerts[] = sprintf( __( 'Warning: Product <strong>%s</strong> has %d Pending Requests but only %d quota remaining!', 'ilm-sponsorship-manager' ), $title, $t->total_req, (int)$available );
			}
		}
		
		// 3. Refund Reviews
		$table_refunds = $wpdb->prefix . 'ilm_sponsorship_refund_reviews';
		$pending_refunds = $wpdb->get_var("SELECT COUNT(*) FROM {$table_refunds} WHERE status = 'pending'");
		if ( $pending_refunds > 0 ) {
			$alerts[] = sprintf( __( 'There are <strong>%d Refund Reviews</strong> that require manual action.', 'ilm-sponsorship-manager' ), $pending_refunds );
		}
		
		return $alerts;
	}
	
	private function get_top_sponsors() {
		global $wpdb;
		$table_contributions = $wpdb->prefix . 'ilm_sponsorship_contributions';
		
		$sponsors = $wpdb->get_results("
			SELECT sponsor_user_id, SUM(amount) as total_amount, SUM(quantity) as total_units
			FROM {$table_contributions}
			GROUP BY sponsor_user_id
			ORDER BY total_amount DESC
			LIMIT 5
		");
		
		return $sponsors;
	}
	
	private function get_recent_logs() {
		global $wpdb;
		$table_logs = $wpdb->prefix . 'ilm_sponsorship_logs';
		
		return $wpdb->get_results("
			SELECT * FROM {$table_logs}
			ORDER BY created_at DESC
			LIMIT 10
		");
	}
}
