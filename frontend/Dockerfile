# Frontend Dockerfile - Multi-stage build for React/Vite application
# Stage 1: Build
FROM node:20-alpine AS builder

WORKDIR /app

# Copy package files first for better layer caching
COPY package*.json ./

# Install dependencies
RUN npm ci

# Copy source code
COPY . .

# Build the application
RUN npm run build

# Stage 2: Production output (optional - for standalone serving)
FROM nginx:alpine AS production

# Copy built assets from builder stage
COPY --from=builder /app/dist /usr/share/nginx/html

# Copy nginx configuration if needed
# COPY nginx.conf /etc/nginx/conf.d/default.conf

EXPOSE 80

CMD ["nginx", "-g", "daemon off;"]

# Default stage: Just output the build artifacts
FROM alpine AS output

WORKDIR /app

# Copy built files
COPY --from=builder /app/dist ./dist

# This stage is used with docker-compose to copy files to host
CMD ["cp", "-r", "/app/dist/.", "/output/"]
