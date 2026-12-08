<?php
/**
 * Store Monit integration - adds the storemonit-verification meta tag to <head>.
 * Compatible with PrestaShop 1.7, 8 and 9.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class Storemonit extends Module
{
    const CONFIG_KEY = 'STOREMONIT_VERIFICATION';

    public function __construct()
    {
        $this->name = 'storemonit';
        $this->tab = 'analytics_stats';
        $this->version = '1.0.0';
        $this->author = 'Store Monit';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = ['min' => '1.7.0.0', 'max' => _PS_VERSION_];

        parent::__construct();

        $this->displayName = $this->trans('Store Monit integration', [], 'Modules.Storemonit.Admin');
        $this->description = $this->trans('Adds the storemonit-verification meta tag to the page head.', [], 'Modules.Storemonit.Admin');
    }

    /**
     * Tells PrestaShop (1.7.6+) that this module uses the modern (Symfony/XLF) translation system.
     */
    public function isUsingNewTranslationSystem()
    {
        return true;
    }

    public function install()
    {
        return parent::install() && $this->registerHook('displayHeader');
    }

    public function uninstall()
    {
        return Configuration::deleteByName(self::CONFIG_KEY) && parent::uninstall();
    }

    public function getContent()
    {
        $output = '';

        if (Tools::isSubmit('submitSmConnector')) {
            $value = trim((string) Tools::getValue(self::CONFIG_KEY));

            if ($value !== '' && !preg_match('/^[A-Za-z0-9_\-]+$/', $value)) {
                $output .= $this->displayError($this->trans('Invalid value. Allowed characters: letters, digits, "_" and "-".', [], 'Modules.Storemonit.Admin'));
            } else {
                Configuration::updateValue(self::CONFIG_KEY, $value);
                $output .= $this->displayConfirmation($this->trans('Settings updated.', [], 'Modules.Storemonit.Admin'));
            }
        }

        return $output . $this->renderForm();
    }

    protected function renderForm()
    {
        $helper = new HelperForm();
        $helper->module = $this;
        $helper->table = $this->table;
        $helper->name_controller = $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->submit_action = 'submitSmConnector';
        $helper->default_form_language = (int) $this->context->language->id;
        $helper->fields_value = [
            self::CONFIG_KEY => Tools::getValue(self::CONFIG_KEY, Configuration::get(self::CONFIG_KEY)),
        ];

        $form = [
            'form' => [
                'legend' => ['title' => $this->trans('Store Monit settings', [], 'Modules.Storemonit.Admin'), 'icon' => 'icon-cogs'],
                'input' => [
                    [
                        'type' => 'text',
                        'label' => $this->trans('Verification content', [], 'Modules.Storemonit.Admin'),
                        'name' => self::CONFIG_KEY,
                        'col' => 5,
                    ],
                ],
                'submit' => ['title' => $this->trans('Save', [], 'Modules.Storemonit.Admin')],
            ],
        ];

        return $helper->generateForm([$form]);
    }

    public function hookDisplayHeader()
    {
        $value = (string) Configuration::get(self::CONFIG_KEY);
        if ($value === '') {
            return '';
        }

        return '<meta name="storemonit-verification" content="' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '">' . "\n";
    }
}
