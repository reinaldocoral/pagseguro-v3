<?php

namespace ReinaldoCoral\Pagseguro\Checkout\Objects;

class Order {
    private string $id;
    private string $reference_id;
    private Customer $customer;
    private $shipping;
    private $items;
    private $charges;
    private $qrcodes;
    private $links;
    private $notification_urls;
    private $order_status;
    private $created_at;
    private $charge_boleto_element;
    private $charge_pix_element;

    public function setInit()
    {
        $this->charge_boleto_element = $this->getChargeBoleto();
        $this->charge_pix_element = $this->getChargePix();
    }

    public function setId($value)
    {
        $this->id = $value;
    }

    public function getId()
    {
        return $this->id;
    }

    public function getCode()
    {
        return $this->getId();
    }

    public function setReference($value)
    {
        $this->reference_id = $value;
    }

    public function getReference()
    {
        return $this->reference_id;
    }

    public function setDate($value)
    {
        $this->created_at = $value;
    }

    public function getDate()
    {
        return $this->created_at;
    }

    public function setCustomer(Customer $value)
    {
        $this->customer = $value;
    }

    public function getCustomer()
    {
        return $this->customer;
    }

    public function setShipping($value)
    {
        $this->shipping = $value;
    }

    public function getShipping()
    {
        return $this->shipping;
    }

    public function addItems($value)
    {
        $this->items[] = $value;
    }

    public function getItems()
    {
        return $this->items;
    }

    public function setCharges($value)
    {
        $this->charges[] = $value;
    }

    public function getCharges()
    {
        return $this->charges;
    }

    /** DEPRECATED - Use $this->charge_pix_element instead */
    public function setQrCodes($value)
    {
        $this->qrcodes[] = $value;
    }

    /** DEPRECATED - Use $this->charge_pix_element instead */
    public function getQrCodes()
    {
        return $this->qrcodes;
    }

    public function setLinks($value)
    {
        $this->links[] = $value;
    }

    public function getLinks()
    {
        return $this->links;
    }

    public function setNotificationUrls($value)
    {
        $this->notification_urls[] = $value;
    }

    public function getNotificationUrls()
    {
        return $this->notification_urls;
    }

    public function setOrderStatus($value)
    {
        $this->order_status = $value;
    }

    public function getOrderStatus()
    {
        return $this->order_status;
    }

    public function getInstallmentCount()
    {
        return $this->getCharges()[0]['payment_method']['installments'] ?? null;
    }

    public function getPaymentDate()
    {
        return $this->getCharges()[0]['paid_at'] ?? null;
    }

    public function getPaymentMethodType()
    {
        return $this->getCharges()[0]['payment_method']['type'] ?? null;
    }
    
    public function getPaymentMethodCode()
    {
        return null;
    }

    public function getCancelationSource()
    {
        return null;
    }

    public function getGrossAmount()
    {
        return $this->getCharges()[0]['amount']['value'] ?? null;
    }

    public function getNetAmount()
    {
        return $this->getGrossAmount();
    }

    public function getDiscountAmount()
    {
        return null;
    }

    public function getExtraAmount()
    {
        return null;
    }

    public function getFeeAmount()
    {
        return null;
    }

    public function getEscrowEndDate()
    {
        return null;
    }

    private function getChargesObject()
    {
        return json_decode(json_encode($this->getCharges()), false);
    }

    public function getLastCharge()
    {
        if( $charges = $this->getChargesObject() ?? [] ){
            return $charges[ count($charges) - 1 ];
        }
        return null;
    }

    private function getChargeBoleto()
    {
        if( $charges = $this->getChargesObject() ?? [] ){

            $result = array_filter($charges ?? [], function($item) {
                return $item->payment_method->type === 'BOLETO';
            });
            
            if (!empty($result)) {
                $lastKey = array_key_last($result);
                return $lastKey !== null ? $result[$lastKey] : null;
            }
        }
        return null;
    }

    private function getChargePix()
    {
        if( $charges = $this->getChargesObject() ?? [] ){

            $result = array_filter($charges ?? [], function($item) {
                return $item->payment_method->type === 'PIX';
            });
            
            if (!empty($result)) {
                $lastKey = array_key_last($result);
                return $lastKey !== null ? $result[$lastKey] : null;
            }
        }
        return null;
    }

    public function hasBoleto()
    {
        if( $charge = $this->charge_boleto_element ?? null ){
            return true;
        }
        return false;
    }

    public function getBoletoPdfUrl()
    {
        if( !$this->hasBoleto() ){
            return null;
        }

        $charge = $this->charge_boleto_element; 
        $result = array_filter($charge->links ?? [], function($item) {
            return $item->media === 'application/pdf';
        });
        
        if ( !empty($result)) {
            return $result[ array_key_first($result) ]->href ?? null;
        }

        return null;
    }

    public function getBoletoBarcode()
    {
        if( !$this->hasBoleto() ){
            return (object) [
                'barcode' => null,
                'formatted_barcode' => null,
            ];
        }

        $charge = $this->charge_boleto_element;
        return (object) [
            'barcode' => $charge->payment_method->boleto->barcode ?? null,
            'formatted_barcode' => $charge->payment_method->boleto->formatted_barcode ?? null,
        ];
    }

    public function getBoletoExpirationDate()
    {
        if( !$this->hasBoleto() ){
            return null;
        }

        return $this->charge_boleto_element->payment_method->boleto->due_date;
    }

    public function getBoletoValor()
    {
        if( !$this->hasBoleto() ){
            return null;
        }

        return $this->charge_boleto_element->amount->value;
    }

    /** DEPRECATED - Use $this->charge_pix_element instead */
    private function getQrCodesObject()
    {
        return json_decode(json_encode($this->getQrCodes()), false);
    }

    public function getPixExpirationDate()
    {
        if( ! $this->charge_pix_element ){
            return null;
        }

        return $this->charge_pix_element->payment_method->pix->expiration_date ?? null;
    }

    public function getPixCopiaCola()
    {
        if( ! $this->charge_pix_element ){
            return null;
        }

        return $this->charge_pix_element->qr_code->text ?? null;
    }

    public function getPixQrCodePng()
    {
        if( ! $this->charge_pix_element ){
            return null;
        }

        $result = array_filter($this->charge_pix_element->links ?? [], function($item) {
            return $item->rel === 'QRCODE.PNG';
        });
        
        if ( !empty($result)) {
            return $result[ array_key_first($result) ]->href ?? null;
        }
            
        return null;
    }
    
    public function getPixQrCodeBase64()
    {
        if( ! $this->charge_pix_element ){
            return null;
        }

        $result = array_filter($this->charge_pix_element->links ?? [], function($item) {
            return $item->rel === 'QRCODE.BASE64';
        });
        
        if ( !empty($result)) {
            $link_qrcode = $result[ array_key_first($result) ];            
            if($link_qrcode->href ?? null){
                return file_get_contents($link_qrcode->href);
            }
        }
            
        return null;
    }
}