<?php
/**
 * Elementor widget for Cross Site Search.
 *
 * @package Cross_Site_Search
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Custom Elementor widget for cross-site search.
 */
class CSS_Cross_Site_Search_Elementor_Widget extends \Elementor\Widget_Base {

	/**
	 * Get widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'cross-site-search';
	}

	/**
	 * Get widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Cross Site Search', 'cross-site-search' );
	}

	/**
	 * Get widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-search';
	}

	/**
	 * Get widget categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( 'cross-site-search' );
	}

	/**
	 * Register widget controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		// Content Section
		$this->start_controls_section(
			'content_section',
			array(
				'label' => __( 'Content', 'cross-site-search' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'placeholder_text',
			array(
				'label'       => __( 'Placeholder Text', 'cross-site-search' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => __( 'Search across sites...', 'cross-site-search' ),
				'placeholder' => __( 'Enter placeholder text', 'cross-site-search' ),
			)
		);

		$this->add_control(
			'button_text',
			array(
				'label'       => __( 'Button Text', 'cross-site-search' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => __( 'Search', 'cross-site-search' ),
				'placeholder' => __( 'Enter button text', 'cross-site-search' ),
			)
		);

		$this->add_control(
			'show_button',
			array(
				'label'        => __( 'Display Button', 'cross-site-search' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => __( 'Show', 'cross-site-search' ),
				'label_off'    => __( 'Hide', 'cross-site-search' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'results_behavior',
			array(
				'label'   => __( 'Results Behavior', 'cross-site-search' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'ajax',
				'options' => array(
					'ajax'      => __( 'Inline AJAX (default)', 'cross-site-search' ),
					'wordpress' => __( 'Redirect to WordPress search page', 'cross-site-search' ),
					'custom'    => __( 'Redirect to custom page', 'cross-site-search' ),
				),
				'description' => __( 'Choose how search results should be displayed.', 'cross-site-search' ),
			)
		);

		$this->add_control(
			'custom_results_url',
			array(
				'label'       => __( 'Custom Results Page URL', 'cross-site-search' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'placeholder' => home_url( '/search-results/' ),
				'description' => __( 'Full URL for the custom results page.', 'cross-site-search' ),
				'condition'   => array(
					'results_behavior' => 'custom',
				),
			)
		);

		$this->add_control(
			'custom_query_param',
			array(
				'label'       => __( 'Custom Query Parameter', 'cross-site-search' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => 'q',
				'description' => __( 'Query string parameter name to pass the search term.', 'cross-site-search' ),
				'condition'   => array(
					'results_behavior' => 'custom',
				),
			)
		);

		$this->add_control(
			'results_container_id',
			array(
				'label'       => __( 'Results Container ID', 'cross-site-search' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => 'css-search-results',
				'description' => __( 'Unique ID for the results container (optional)', 'cross-site-search' ),
			)
		);

		$this->end_controls_section();

		// Style Section
		$this->start_controls_section(
			'style_section',
			array(
				'label' => __( 'Style', 'cross-site-search' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'form_layout',
			array(
				'label'   => __( 'Layout', 'cross-site-search' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'inline',
				'options' => array(
					'inline'  => __( 'Inline', 'cross-site-search' ),
					'stacked' => __( 'Stacked', 'cross-site-search' ),
				),
			)
		);

		$this->add_control(
			'input_width',
			array(
				'label'      => __( 'Input Width', 'cross-site-search' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array(
						'min' => 100,
						'max' => 1000,
					),
					'%'  => array(
						'min' => 10,
						'max' => 100,
					),
				),
				'default'    => array(
					'unit' => '%',
					'size' => 100,
				),
				'selectors'  => array(
					'{{WRAPPER}} .css-search-input' => 'width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'input_typography',
				'label'    => __( 'Input Typography', 'cross-site-search' ),
				'selector' => '{{WRAPPER}} .css-search-input',
			)
		);

		$this->add_control(
			'input_color',
			array(
				'label'     => __( 'Input Text Color', 'cross-site-search' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .css-search-input' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'input_bg_color',
			array(
				'label'     => __( 'Input Background Color', 'cross-site-search' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .css-search-input' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'     => 'input_border',
				'label'    => __( 'Input Border', 'cross-site-search' ),
				'selector' => '{{WRAPPER}} .css-search-input',
			)
		);

		$this->add_control(
			'input_border_radius',
			array(
				'label'      => __( 'Input Border Radius', 'cross-site-search' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .css-search-input' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'button_bg_color',
			array(
				'label'     => __( 'Button Background Color', 'cross-site-search' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .css-search-button' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'button_text_color',
			array(
				'label'     => __( 'Button Text Color', 'cross-site-search' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .css-search-button' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'button_typography',
				'label'    => __( 'Button Typography', 'cross-site-search' ),
				'selector' => '{{WRAPPER}} .css-search-button',
			)
		);

		$this->add_control(
			'button_border_radius',
			array(
				'label'      => __( 'Button Border Radius', 'cross-site-search' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .css-search-button' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		// Results Style Section
		$this->start_controls_section(
			'results_style_section',
			array(
				'label' => __( 'Results Style', 'cross-site-search' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'results_bg_color',
			array(
				'label'     => __( 'Results Background Color', 'cross-site-search' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .css-search-results' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'results_typography',
				'label'    => __( 'Results Typography', 'cross-site-search' ),
				'selector' => '{{WRAPPER}} .css-search-results .css-result-item',
			)
		);

		$this->add_control(
			'results_link_color',
			array(
				'label'     => __( 'Link Color', 'cross-site-search' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .css-search-results .css-result-item a' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Render widget output on the frontend.
	 *
	 * @return void
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();

		$placeholder = ! empty( $settings['placeholder_text'] ) ? esc_attr( $settings['placeholder_text'] ) : __( 'Search across sites...', 'cross-site-search' );
		$button_text = ! empty( $settings['button_text'] ) ? esc_attr( $settings['button_text'] ) : __( 'Search', 'cross-site-search' );
		$container_id = ! empty( $settings['results_container_id'] ) ? esc_attr( $settings['results_container_id'] ) : 'css-search-results';
		$show_button  = ! isset( $settings['show_button'] ) || 'yes' === $settings['show_button'];
		$behavior     = ! empty( $settings['results_behavior'] ) ? esc_attr( $settings['results_behavior'] ) : 'ajax';
		$custom_url   = ! empty( $settings['custom_results_url'] ) ? esc_url( $settings['custom_results_url'] ) : '';
		$custom_param = ! empty( $settings['custom_query_param'] ) ? sanitize_key( $settings['custom_query_param'] ) : 'q';
		$layout_class = 'inline' === $settings['form_layout'] ? 'css-search-form-inline' : 'css-search-form-stacked';
		$form_classes = $layout_class;

		if ( ! $show_button ) {
			$form_classes .= ' css-search-form-no-button';
		}

		?>
		<div class="css-cross-site-search-widget">
			<form
				class="css-search-form <?php echo esc_attr( $form_classes ); ?>"
				role="search"
				data-behavior="<?php echo esc_attr( $behavior ); ?>"
				data-custom-url="<?php echo esc_attr( $custom_url ); ?>"
				data-query-param="<?php echo esc_attr( $custom_param ); ?>"
			>
				<input 
					type="search" 
					class="css-search-input" 
					placeholder="<?php echo esc_attr( $placeholder ); ?>"
					aria-label="<?php esc_attr_e( 'Search term', 'cross-site-search' ); ?>"
				/>
				<?php if ( $show_button ) : ?>
					<button type="submit" class="css-search-button">
						<?php echo esc_html( $button_text ); ?>
					</button>
				<?php endif; ?>
			</form>
			<?php if ( 'ajax' === $behavior ) : ?>
				<div id="<?php echo esc_attr( $container_id ); ?>" class="css-search-results"></div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render widget output in the editor.
	 *
	 * @return void
	 */
	protected function content_template() {
		?>
		<#
		var placeholder = settings.placeholder_text || '<?php echo esc_js( __( 'Search across sites...', 'cross-site-search' ) ); ?>';
		var buttonText = settings.button_text || '<?php echo esc_js( __( 'Search', 'cross-site-search' ) ); ?>';
		var containerId = settings.results_container_id || 'css-search-results';
		var layoutClass = 'inline' === settings.form_layout ? 'css-search-form-inline' : 'css-search-form-stacked';
		var showButton = 'yes' === settings.show_button || !settings.show_button;
		var behavior = settings.results_behavior || 'ajax';
		var customUrl = settings.custom_results_url || '';
		var customParam = settings.custom_query_param || 'q';
		var formClasses = layoutClass;
		if ( ! showButton ) {
			formClasses += ' css-search-form-no-button';
		}
		#>
		<div class="css-cross-site-search-widget">
			<form class="css-search-form {{{ formClasses }}}" role="search" data-behavior="{{{ behavior }}}" data-custom-url="{{ customUrl }}" data-query-param="{{ customParam }}">
				<input 
					type="search" 
					class="css-search-input" 
					placeholder="{{{ placeholder }}}"
				/>
				<# if ( showButton ) { #>
					<button type="submit" class="css-search-button">{{{ buttonText }}}</button>
				<# } #>
			</form>
			<# if ( 'ajax' === behavior ) { #>
				<div id="{{{ containerId }}}" class="css-search-results"></div>
			<# } #>
		</div>
		<?php
	}
}

