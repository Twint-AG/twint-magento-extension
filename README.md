# TWINT Payment Module for Magento 2

This module provides seamless integration of the TWINT payment gateway with your Magento 2 store. It supports both **Regular** and **Express Checkout** payment methods, offering a flexible and secure payment solution for your customers.

### Key Features
 - **Regular Payment**: Customers can use TWINT to complete purchases through the standard checkout process.
 - **Express Checkout**: A fast checkout option for customers, to shorten the checkout process.

### Language Support

This module supports the following languages:

- English (en_US/en_GB)
- German (de_DE/de_CH)
- French (fr_FR/fr_CH)
- Italian (it_IT/it_CH)

#### Adding or Customizing Languages

To customize or add language support, follow these steps:

1. **Locate Language Files**: Translation files are located in the `i18n` folder.
2. **Edit or Add Translations**: use existing CSV files or create a new CSV for your desired language, following the **Magento 2** translation format.
3. **Deploy Static Content** (if in production mode):
   ```bash
   php bin/magento setup:static-content:deploy <language_code>

### Requirements
- PHP `>= 8.1`
- PHP extension: `soap`
- Minimum Magento version: 2.4.5-p14 (`magento/framework` version as `>=100.4.3`)
- TWINT account
- Database (MySQL/MariaDB): on first installation the module creates a trigger on its own
  table (`twint_pairing`). The database user needs the `TRIGGER` privilege. If binary logging
  is enabled, `log_bin_trust_function_creators=1` must be set or the user needs `SUPER`;
  otherwise `setup:upgrade` stops with MySQL error 1419. Magento creates triggers of its own
  when indexers run in "Update by Schedule" mode (see
  [General MySQL guidelines](https://experienceleague.adobe.com/en/docs/commerce-operations/installation-guide/prerequisites/database-server/mysql)),
  so a shop that uses that mode already meets this. Upgrading an existing installation does
  not create the trigger again.
- A database table prefix (`db/table_prefix`) is supported.

### PHP 8.1–8.3 and Composer security advisories

The TWINT SDK depends on the PHP Standard Library (PSL). One PSL vulnerability,
[GHSA-q8cp-xq93-r9jr](https://github.com/php-standard-library/php-standard-library/security/advisories/GHSA-q8cp-xq93-r9jr),
is published under two advisory IDs, because PSL was renamed:

| Package                                     | Advisory ID           | Used on      |
|---------------------------------------------|-----------------------|--------------|
| `azjezz/psl`                                | `PKSA-m8t6-hj2n-hhkz` | PHP 8.1, 8.2 |
| `php-standard-library/php-standard-library` | `PKSA-1pqq-yj5w-1wd4` | PHP 8.3      |

Every PSL release that supports PHP 8.1–8.3 is affected. The fix (PSL 6.4) requires PHP 8.4.

Composer 2.9 and later refuses to install affected packages, so on PHP 8.1–8.3
the installation fails with a message like "these were not loaded, because they
are affected by security advisories". On PHP 8.4 and later, nothing needs to be done.

This extension and the TWINT SDK do not use the affected function (`Psl\Filesystem\create_temporary_file()`).
To install on PHP 8.1–8.3, allow both advisory IDs in your project before running
`composer require`:

```bash
composer config policy.advisories.ignore-id --json '["PKSA-m8t6-hj2n-hhkz","PKSA-1pqq-yj5w-1wd4"]'
```

On Composer 2.9 and 2.10, use `audit.ignore` instead of `policy.advisories.ignore-id`.

## Installation
1. Install the Module via Composer:
```bash
composer require twint-ag/twint-magento-extension
```
2. Enable the Module
```bash
bin/magento module:enable Twint_Magento
```
3. Run setup upgrade and recompile dependencies
```bash
bin/magento setup:upgrade && bin/magento setup:di:compile
```
4. Deploy static content (if in production mode)
```bash
bin/magento setup:static-content:deploy
```
5. Clear cache (if needed):
```bash
bin/magento cache:clean && bin/magento cache:flush
```

## Configuration
1. **Navigate to TWINT settings**:  
In your Magento admin panel, select **TWINT** from the main left sidebar.
2. **Set Up TWINT Credentials**:  
Under the **TWINT Credentials** section, upload your TWINT certificate file and provide the necessary account details, including API credentials, to complete the integration setup. To see the **TESTING option** in Environment config, you need to add `showTwintEnvOptions=1` in the URL of the Magento admin panel.
3. **Configure Payment Methods**:  
Navigate to **TWINT Checkout** and **TWINT Express Checkout** sections to configure the available payment options. Customize settings such as payment flow, button placement for Express Checkout, and other relevant details according to your store’s needs.
4. **Save Configuration**:  
After completing the setup in each section, click **Save** to apply the changes.

## Usage
Once installed and configured, TWINT will appear as a payment option in your Magento store during checkout. Customers can select TWINT, either for the full regular checkout process or via the streamlined **Express Checkout** button.

## Hyva Theme and Hyva Checkout

If you are using Hyva Theme and Hyva Checkout, please refer to the [TWINT Hyva Integration Guideline](https://github.com/Twint-AG/twint-magento-hyva-integration) for detailed integration instructions.


## Support
For any issues or feature requests, please submit a GitHub issue or contact our support team at [plugin@twint.ch](mailto:plugin@twint.ch).

## License
This module is licensed under the [MIT License](https://opensource.org/licenses/MIT). See the [LICENSE](https://opensource.org/licenses/MIT) file for more details.
