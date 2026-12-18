<?php

namespace ReinaldoCoral\Pagseguro\Payment;

use ReinaldoCoral\Pagseguro\Domains\HttpResponse;

class PagamentoResponse extends HttpResponse
{
    private $pix_element = null;
    private $boleto_element = null;
    private $last_charge_element = null;

    public function __construct($response)
    {
        parent::__construct($response);

        $this->pix_element = $this->getQRCodes();
        $this->boleto_element = $this->getChargeBoleto();
        $this->last_charge_element = $this->getLastCharge();
    }

    public function getPayload()
    {
        return $this->body();
    }

    public function getCode()
    {
        return $this->successful() ? $this->object()->id : null;
    }

    public function getOrderCode()
    {
        return $this->getCode();
    }

    public function getPagamentoCode()
    {
        if( $this->last_charge_element ){
            return $this->last_charge_element->id;
        }

        return null;
    }

    public function getOrderPagamentoStatus()
    {
        if( $this->last_charge_element ){
            return $this->last_charge_element->status;
        }       

        return null;
    }

    public function getPagamentoUrl()
    {
        $result = array_filter($this->object()->links ?? [], function($item) {
            return $item->rel === 'PAY' && $item->type === 'GET';
        });
        
        if ( !empty($result)) {
            return $result[ array_key_first($result) ]->href ?? null;
        }
        return null;
    }

    public function getLastCharge()
    {
        if( $charges = $this->object()->charges ?? [] ){
            return $charges[ count($charges) - 1 ];
        }
        return null;
    }

    private function getChargeBoleto()
    {
        if( $charges = $this->object()->charges ?? [] ){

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
    
    public function hasBoleto()
    {
        if( $this->boleto_element ){
            return true;
        }
        return false;
    }

    public function getBoletoPdfUrl()
    {
        if( !$this->hasBoleto() ){
            return null;
        }

        $charge = $this->boleto_element;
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

        $charge = $this->boleto_element;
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

        return $this->boleto_element->payment_method->boleto->due_date;
    }

    public function getBoletoValor()
    {
        if( !$this->hasBoleto() ){
            return null;
        }

        return $this->boleto_element->amount->value;
    }

    private function getQRCodes()
    {
        if( $charges = $this->object()->charges ?? [] ){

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

    public function getPixExpirationDate()
    {
        if( ! $this->pix_element ){
            return null;
        }

        return $this->pix_element->payment_method->pix->expiration_date ?? null;
    }

    public function getPixCopiaCola()
    {
        if( ! $this->pix_element ){
            return null;
        }

        return $this->pix_element->qr_code->text ?? null;
    }

    public function getPixQrCodePng()
    {
        if( ! $this->pix_element ){
            return null;
        }

        $result = array_filter($this->pix_element->links ?? [], function($item) {
            return $item->rel === 'QRCODE.PNG';
        });
        
        if ( !empty($result)) {
            return $result[ array_key_first($result) ]->href ?? null;
        }
            
        return null;
    }
    
    public function getPixQrCodeBase64()
    {
        if( ! $this->pix_element ){
            return null;
        }

        $result = array_filter($this->pix_element->links ?? [], function($item) {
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





