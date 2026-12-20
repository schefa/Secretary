# The test runner of `make e2e`: Playwright with its browsers, plus the
# packages of package.json. They go to /node_modules, where the tests mounted
# at /e2e find them, so nothing is installed into the checkout.
#
# The image's release and the one of @playwright/test in package.json must be
# the same: each release drives the browsers it came with.
FROM mcr.microsoft.com/playwright:v1.66.0-noble

COPY package.json package-lock.json /
RUN cd / && npm ci --no-audit --no-fund

WORKDIR /e2e
