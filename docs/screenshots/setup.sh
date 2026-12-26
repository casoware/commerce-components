#!/usr/bin/env bash
# Install the demo store. Runs inside the "setup" container.
set -euo pipefail
cd /var/www/html

wp core install --url=http://demo.example.com --title='Demo Store' \
	--admin_user=demo --admin_password=demo --admin_email=admin@example.com --skip-email
wp option update blogdescription ''
wp rewrite structure '/%postname%/'
wp plugin install woocommerce --version=11.4.1 --activate
wp transient delete _wc_activation_redirect # Otherwise the next install command ends in a redirect.
wp plugin install /dist/casoware-commerce-components.zip --activate

# Drop outgoing mail.
mkdir -p wp-content/mu-plugins
echo "<?php add_filter( 'pre_wp_mail', '__return_true' );" > wp-content/mu-plugins/demo-mail.php

wp option update woocommerce_coming_soon no
wp option update woocommerce_onboarding_profile '{"skipped":true}' --format=json
wp option update woocommerce_show_marketplace_suggestions no
wp option update woocommerce_allow_tracking no
wp option update woocommerce_store_address '100 Example Street'
wp option update woocommerce_store_city Springfield
wp option update woocommerce_store_postcode 62701
wp option update woocommerce_default_country US:IL
wp option update woocommerce_currency USD

wc() { wp wc "$@" --user=demo; }
wc payment_gateway update cod --enabled=true
wc shipping_zone_method create 0 --method_id=flat_rate --settings='{"cost":"12.00"}'

wp user update demo --display_name='Alex Example'
wp user create sam sam@example.com --role=shop_manager --display_name='Sam Example' --porcelain

wc product create --name='Ceramic Mug' --slug=ceramic-mug --regular_price=18
wc product create --name='Linen Tea Towel' --slug=linen-tea-towel --regular_price=14

wp plugin is-active casoware-commerce-components
