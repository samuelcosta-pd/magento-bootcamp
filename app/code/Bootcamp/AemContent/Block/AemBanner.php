<?php
namespace Bootcamp\AemContent\Block;

use Magento\Framework\View\Element\Template;
use Magento\Framework\HTTP\Client\Curl;

class AemBanner extends Template
{
    protected $curl;

    public function __construct(
        Template\Context $context,
        Curl $curl,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->curl = $curl;
    }

    public function getBanner()
    {
        // 🔹 fallback padrão (caso algo dê errado)
        $fallback = [
            'title' => 'Bootcamp',
            'text' => '<p>Erro ao carregar conteúdo do AEM</p>',
            'success' => false
        ];

        try {
            // 🔐 autenticação AEM
            $this->curl->setCredentials('admin', '85712901');

            // ⏱ evita travar página
            $this->curl->setTimeout(5);

            // 📡 chamada ao AEM
            $this->curl->get(
                'http://172.23.1.151:4502/content/experience-fragments/bootcamp/us/en/banner-promo-bootcamp/master.model.json'
            );

            // ❗ valida status HTTP
            if ($this->curl->getStatus() !== 200) {
                return $fallback;
            }

            // 📦 decodifica JSON
            $data = json_decode($this->curl->getBody(), true);

            if (!$data) {
                return $fallback;
            }

            // 📍 navega até os items
            $items = $data[':items']['root'][':items'] ?? [];

            $title = null;
            $text = null;

            foreach ($items as $item) {

                $type = $item[':type'] ?? '';

                if ($type === 'bootcamp/components/title' && !empty($item['text'])) {
                    $title = $item['text'];
                }

                if ($type === 'bootcamp/components/text' && !empty($item['text'])) {
                    $text = $item['text'];
                }
            }

            // ❗ fallback se não encontrou nada
            if (!$title && !$text) {
                return $fallback;
            }

            return [
                'title' => $title ?? $fallback['title'],
                'text' => $text ?? $fallback['text'],
                'success' => true
            ];

        } catch (\Exception $e) {
            return $fallback;
        }
    }
}