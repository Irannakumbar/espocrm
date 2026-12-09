FROM espocrm/espocrm:10.1.5-apache

# Bake fork customizations (W5-W6 custom modules, hooks, API endpoints, and UI views) into the image
COPY --chown=www-data:www-data custom/Espo/Custom /var/www/html/custom/Espo/Custom
COPY --chown=www-data:www-data client/custom /var/www/html/client/custom

# Support Railway's dynamic $PORT while preserving the official EspoCRM entrypoint
COPY docker/railway-entrypoint.sh /usr/local/bin/railway-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/railway-entrypoint.sh \
    && chmod +x /usr/local/bin/railway-entrypoint.sh

ENTRYPOINT ["railway-entrypoint.sh"]
CMD ["apache2-foreground"]
