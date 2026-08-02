# Citra antarmuka Vue.
#
# Dibangun dua tahap. Tahap pertama memerlukan Node beserta seluruh dependensi
# pengembangan untuk mengompilasi TypeScript dan Vite. Tahap kedua hanya
# menyalin hasil kompilasinya, sehingga citra akhir berisi Nginx dan berkas
# statis saja, tanpa Node dan tanpa node_modules.

FROM node:22-alpine AS build

WORKDIR /app

RUN corepack enable

# Lapisan dependensi dipisah dari kode agar perubahan pada src tidak memaksa
# pemasangan ulang seluruh paket.
COPY package.json pnpm-lock.yaml ./
RUN pnpm install --frozen-lockfile

COPY . .

# Vite menanamkan nilai ini ke dalam berkas hasil kompilasi, jadi alamat API
# ditentukan saat citra dibangun, bukan saat kontainer dijalankan. Nilai
# bawaannya menunjuk ke localhost karena peramban berjalan di mesin penguji,
# bukan di dalam jaringan Docker.
ARG VITE_API_BASE_URL=http://localhost:8000/api
ENV VITE_API_BASE_URL=$VITE_API_BASE_URL

RUN pnpm build

FROM nginx:1.27-alpine AS runtime

COPY docker/nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=build /app/dist /usr/share/nginx/html

EXPOSE 80
