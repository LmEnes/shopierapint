<?php
class ControllerExtensionPaymentShopier extends Controller {
	private $error = array();

	public function index() {
		$this->load->language('extension/payment/shopier');

		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('setting/setting');

		if (($this->request->server['REQUEST_METHOD'] == 'POST') && $this->validate()) {
			$this->model_setting_setting->editSetting('payment_shopier', $this->request->post);

			$this->session->data['success'] = $this->language->get('text_success');

			$this->response->redirect($this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=payment', true));
		}

		$data['heading_title'] = $this->language->get('heading_title');

		$data['text_edit'] = $this->language->get('text_edit');
		$data['text_enabled'] = $this->language->get('text_enabled');
		$data['text_disabled'] = $this->language->get('text_disabled');
		$data['text_all_zones'] = $this->language->get('text_all_zones');

		$data['entry_vendor'] = $this->language->get('entry_vendor');
		$data['entry_secret_key'] = $this->language->get('entry_secret_key');
		$data['entry_payment_url'] = $this->language->get('entry_payment_url');
		$data['entry_order_status'] = $this->language->get('entry_order_status');
		$data['entry_website_index'] = $this->language->get('entry_website_index');
		//$data['entry_sort_order'] = $this->language->get('entry_sort_order');
		$data['entry_geo_zone'] = $this->language->get('entry_geo_zone');
		$data['entry_status'] = $this->language->get('entry_status');
		$data['entry_response_url'] = $this->language->get('entry_response_url');
		$url = new Url(HTTP_CATALOG, $this->config->get('config_secure') ? HTTP_CATALOG : HTTPS_CATALOG);
		$data['response_url'] = $url->link('extension/payment/shopier/response', '', true);

		$data['button_save'] = $this->language->get('button_save');
		$data['button_cancel'] = $this->language->get('button_cancel');

		if (isset($this->error['warning'])) {
			$data['error_warning'] = $this->error['warning'];
		} else {
			$data['error_warning'] = '';
		}

		if (isset($this->error['payment_api_key'])) {
			$data['error_api_key'] = $this->error['api_key'];
		} else {
			$data['error_api_key'] = '';
		}

		if (isset($this->error['payment_secret'])) {
			$data['error_secret'] = $this->error['secret'];
		} else {
			$data['error_secret'] = '';
		}
		
		if (isset($this->error['payment_payment_url'])) {
			$data['error_payment_url'] = $this->error['payment_url'];
		} else {
			$data['error_payment_url'] = '';
		}
		
		if (isset($this->error['payment_website_index'])) {
			$data['website_index'] = $this->error['website_index'];
		} else {
			$data['error_website_index'] = '';
		}

		/*if (isset($this->error['sort_order'])) {
			$data['error_sort_order'] = $this->error['sort_order'];
		} else {
			$data['error_sort_order'] = '';
		}
*/
		$data['breadcrumbs'] = array();

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true)
		);

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('text_extension'),
			'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=payment', true)
		);

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/payment/shopier', 'user_token=' . $this->session->data['user_token'], true)
		);

		$data['action'] = $this->url->link('extension/payment/shopier', 'user_token=' . $this->session->data['user_token'], true);

		$data['cancel'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=payment', true);

		if (isset($this->request->post['payment_shopier_api_key'])) {
			$data['payment_shopier_api_key'] = $this->request->post['payment_shopier_api_key'];
		} else {
			$data['payment_shopier_api_key'] = $this->config->get('payment_shopier_api_key');
		}

		if (isset($this->request->post['payment_shopier_secret'])) {
			$data['payment_shopier_secret'] = $this->request->post['payment_shopier_secret'];
		} else {
			$data['payment_shopier_secret'] = $this->config->get('payment_shopier_secret');
		}

		if (isset($this->request->post['payment_shopier_payment_url'])) {
			$data['payment_shopier_payment_url'] = $this->request->post['payment_shopier_payment_url'];
		} else {
			$data['payment_shopier_payment_url'] = $this->config->get('payment_shopier_payment_url');
			if (empty($data['payment_shopier_payment_url'])) {
				$data['payment_shopier_payment_url'] = 'https://www.shopier.com/ShowProduct/api_pay4.php';
			}
		}

		if (isset($this->request->post['payment_shopier_cancel_url'])) {
			$data['payment_shopier_cancel_url'] = $this->request->post['payment_shopier_cancel_url'];
		} else {
			$data['payment_shopier_cancel_url'] = $this->config->get('payment_shopier_cancel_url');
			if (empty($data['payment_shopier_cancel_url'])) {
				$data['payment_shopier_cancel_url'] = 'https://www.shopier.com/pg_sandbox/pg_cancel.php';
			}
		}

		if (isset($this->request->post['payment_shopier_website_index'])) {
			$data['payment_shopier_website_index'] = $this->request->post['shopier_website_index'];
		} else {
			$data['payment_shopier_website_index'] = $this->config->get('payment_shopier_website_index');
			if (empty($data['payment_shopier_website_index'])) {
				$data['payment_shopier_website_index'] = '1';
			}
		}
	/*if (isset($this->request->post['shopier_sort_order'])) {
			$data['shopier_sort_order'] = $this->request->post['shopier_sort_order'];
		} else {
			$data['shopier_sort_order'] = $this->config->get('shopier_sort_order');
			if (empty($data['shopier_sort_order'])){
				$data['shopier_sort_order'] = '1';
			}
		}
		*/
		if (isset($this->request->post['payment_shopier_geo_zone_id'])) {
			$data['payment_shopier_geo_zone_id'] = $this->request->post['payment_shopier_geo_zone_id'];
		} else {
			$data['payment_shopier_geo_zone_id'] = $this->config->get('payment_shopier_geo_zone_id');
		}

		$this->load->model('localisation/geo_zone');

		$data['geo_zones'] = $this->model_localisation_geo_zone->getGeoZones();

		if (isset($this->request->post['payment_shopier_status'])) {
			$data['payment_shopier_status'] = $this->request->post['payment_shopier_status'];
		} else {
			$data['payment_shopier_status'] = $this->config->get('payment_shopier_status');
		}
		
	/*	if (isset($this->request->post['shopier_sort_order'])) {
			$data['shopier_sort_order'] = $this->request->post['shopier_sort_order'];
		} else {
			$data['shopier_sort_order'] = $this->config->get('shopier_sort_order');
		}
*/
		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/payment/shopier', $data));
	}
	
	protected function validate() {
		if (!$this->user->hasPermission('modify', 'extension/payment/shopier')) {
			$this->error['warning'] = $this->language->get('error_permission');
		}

		if (!$this->request->post['payment_shopier_api_key']) {
			$this->error['api_key'] = $this->language->get('error_api_key');
		}

		if (!$this->request->post['payment_shopier_secret']) {
			$this->error['secret'] = $this->language->get('error_secret');
		}
		
		if (!$this->request->post['payment_shopier_payment_url']) {
			$this->error['payment_url'] = $this->language->get('error_payment_url');
		}
		
		if (!$this->request->post['payment_shopier_website_index']) {
			$this->error['shopier_website_index'] = $this->language->get('shopier_website_index');
		}

/*	if (!$this->request->post['shopier_sort_order']) {
			$this->error['sort_order'] = $this->language->get('error_sort_order');
			
		}*/
		return !$this->error;
	}

	public function install() {
		$this->load->model('extension/payment/shopier');

		$this->model_extension_payment_shopier->install();

		$this->load->model('setting/event');
	}

	public function uninstall() {
		$this->load->model('extension/payment/shopier');

		$this->model_extension_payment_shopier->uninstall();
		$this->load->model('setting/event');
	}
}