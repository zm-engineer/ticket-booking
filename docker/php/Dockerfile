FROM php:8.5-cli-trixie

# The SQL Server extension needs the Microsoft ODBC driver.
ADD --chmod=644 https://packages.microsoft.com/keys/microsoft-2025.asc /usr/share/keyrings/microsoft.asc

RUN echo "deb [signed-by=/usr/share/keyrings/microsoft.asc] https://packages.microsoft.com/debian/13/prod trixie main" \
        > /etc/apt/sources.list.d/microsoft.list \
    && echo 'Acquire::Retries "3";' > /etc/apt/apt.conf.d/80-retries \
    && apt-get update \
    && ACCEPT_EULA=Y apt-get install -y --no-install-recommends msodbcsql18 unixodbc-dev unzip \
    && rm -rf /var/lib/apt/lists/*

RUN pecl install pdo_sqlsrv-5.13.3 \
    && docker-php-ext-enable pdo_sqlsrv \
    && docker-php-ext-install pcntl

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
