<?php

class ModelExtensionPaymentShopier extends Model
{

    public function getMethod($address, $total)
    {
        $this->load->language('extension/payment/shopier');

        $query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "zone_to_geo_zone` WHERE geo_zone_id = '" . (int)$this->config->get('shopier_geo_zone_id') . "' AND country_id = '" . (int)$address['country_id'] . "' AND (zone_id = '" . (int)$address['zone_id'] . "' OR zone_id = '0')");

        if (!$this->config->get('shopier_geo_zone_id')) {
            $status = true;
        } elseif ($query->num_rows) {
            $status = true;
        } else {
            $status = false;
        }

        $method_data = array();

        if ($status) {
            $method_data = array(
                'code' => 'shopier',
                'title' => $this->language->get('text_title'),
                'terms' => '',
                'sort_order' => $this->config->get('shopier_sort_order')
            );
        }

        return $method_data;
    }

    public function getOrderProducts($order_id)
    {

        return $this->db->query("SELECT * FROM " . DB_PREFIX . "order_product WHERE order_id = '" . (int)$order_id . "'");
    }

    public function isVirtual($product_id)
    {

        $query = $this->db->query("SELECT * FROM " . DB_PREFIX . "product_to_download WHERE product_id = '" . (int)$product_id . "'");
        if ($query->num_rows) {
            $status = true;
        } else {
            $status = false;
        }
        return $status;
    }

    public function addTransaction($order_id, $payment_id, $installment)
    {
        $this->db->query("INSERT INTO `" . DB_PREFIX . "shopier_payments` SET `order_id` = '" . $order_id . "', payment_id = '" . $payment_id . "', installment = '" . $installment . "'");
    }

    public function getProductCategories($product_id)
    {
        $query = $this->db->query("SELECT category_id FROM " . DB_PREFIX . "product_to_category WHERE product_id = '" . (int)$product_id . "'");
        $categories = array();
        foreach ($query->rows as $row) {
            $category_id = $row['category_id'];
            $category_query = $this->db->query("SELECT name FROM " . DB_PREFIX . "category_description WHERE category_id = '" . (int)$category_id . "' AND language_id = '" . (int)$this->config->get('config_language_id') . "'");
            $categories[] = array(
                'category_id' => $category_id,
                'category_name' => $category_query->row['name']
            );
        }
        return $categories;
    }

    public function getProductTags($product_id)
    {
        $query = $this->db->query("SELECT tag FROM " . DB_PREFIX . "product_description WHERE product_id = '" . (int)$product_id . "' AND language_id = '" . (int)$this->config->get('config_language_id') . "'");
        return $query->row['tag'];
    }

    public function getOrderOptions($order_id)
    {
        $order_option_data = array();
        $order_option_table = DB_PREFIX . "order_option";
        $order_product_table = DB_PREFIX . "order_product";

        $order_option_query = $this->db->query("SELECT $order_option_table.*, $order_product_table.product_id FROM $order_option_table 
        LEFT JOIN $order_product_table ON $order_option_table.order_product_id = $order_product_table.order_product_id WHERE $order_option_table.order_id = '" . (int)$order_id . "'");

        foreach ($order_option_query->rows as $order_option) {
            $order_option_data[] = array(
                'order_option_id' => $order_option['order_option_id'],
                'order_id' => $order_option['order_id'],
                'product_id' => $order_option['product_id'],
                'product_option_id' => $order_option['product_option_id'],
                'product_option_value_id' => $order_option['product_option_value_id'],
                'name' => $order_option['name'],
                'value' => $order_option['value'],
                'type' => $order_option['type'],
            );
        }

        return $order_option_data;
    }

    public function getOrderItemsInfo($order_id)
    {
        $order_items_data = array();

        $order_product_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "order_product WHERE order_id = '" . (int)$order_id . "'");

        foreach ($order_product_query->rows as $order_product) {
            $product_id = $order_product['product_id'];
            $discount_price = $order_product['price'];
            $total = $order_product['total'];
            $quantity = $order_product['quantity'];

            $price_query = $this->db->query("SELECT price FROM " . DB_PREFIX . "product WHERE product_id = '" . (int)$product_id . "'");
            $price = !empty($price_query->row) ? $price_query->row['price'] : $discount_price;

            $tax_query = $this->db->query("SELECT value FROM " . DB_PREFIX . "order_total WHERE order_id = '" . (int)$order_id . "' AND code = 'tax'");
            $total_tax = !empty($tax_query->row) ? $tax_query->row['value'] : 0;

            $subtotal_price = $price * $quantity;
            $subtotal_tax = $subtotal_price * ($total_tax / $total);
            $total_price = $total;

            $order_items_data[$product_id] = array(
                'product_id' => $product_id,
                'price' => $price,
                'discount_price' => $discount_price,
                'subtotal_price' => $subtotal_price,
                'subtotal_tax' => $subtotal_tax,
                'total_tax' => $total_tax,
                'total_price' => $total_price,
            );
        }

        return $order_items_data;
    }

    public function getGeneralOrderInfo($order_id)
    {
        $general_info = array();

        $order_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "order WHERE order_id = '" . (int)$order_id . "'");
        $order = $order_query->row;

        $order_total_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "order_total WHERE order_id = '" . (int)$order_id . "'");
        $totals = $order_total_query->rows;


        $discount_total = 0;
        $discount_tax = 0;
        $shipping_total = 0;
        $shipping_tax = 0;
        $cart_tax = 0;
        $total = 0;
        $total_tax = 0;
        $coupon_codes = array();

        foreach ($totals as $total_row) {
            switch ($total_row['code']) {
                case 'sub_total':
                    $total += $total_row['value'];
                    break;
                case 'tax':
                    $cart_tax += $total_row['value'];
                    $total_tax += $total_row['value'];
                    break;
                case 'shipping':
                    $shipping_total = $total_row['value'];
                    break;
                case 'coupon':
                    $codeExp = explode('(', $total_row['title']);
                    $code = trim(str_replace(')','',$codeExp[1]));
                    $type = $this->db->query("SELECT type FROM " . DB_PREFIX . "coupon WHERE code = '" . $code . "'");
                    $coupon_codes[] = array(
                        'code' => $total_row['title'],
                        'discount_type' => $type->row['type'] ? $type->row['type'] : null,
                        'coupon_amount' => abs($total_row['value'])
                    );
                    $discount_total += $total_row['value'];
                    break;
                case 'voucher':
                    $discount_total += $total_row['value'];
                    break;
                case 'total':
                    $total = $total_row['value'];
                    break;

            }
        }


        $shipping_method = array(
            'id' => $order['shipping_code'],
            'title' => $order['shipping_method']
        );


        $general_info = array(
            'discount_total' => round($this->currency->format(abs($discount_total), $order['currency_code'], $order['currency_value'], false),2),
            'discount_tax' => round($this->currency->format(abs($discount_tax), $order['currency_code'], $order['currency_value'], false),2),
            'shipping_total' => round($this->currency->format($shipping_total, $order['currency_code'], $order['currency_value'], false),2),
            'shipping_tax' => round($this->currency->format($shipping_tax, $order['currency_code'], $order['currency_value'], false),2),
            'cart_tax' => round($this->currency->format($cart_tax, $order['currency_code'], $order['currency_value'], false),2),
            'total' => round($this->currency->format($total, $order['currency_code'], $order['currency_value'], false),2),
            'total_tax' => round($this->currency->format($total_tax, $order['currency_code'], $order['currency_value'], false),2),
            'order_key' => $order_id,
            'shipping_method' => $shipping_method,
            'coupon_codes' => isset($coupon_codes[0]) ? $coupon_codes[0] : null
        );

        return $general_info;
    }


}
