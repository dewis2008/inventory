<?php

/**
 * Application Constants
 * 
 * Centralized constants to avoid magic strings throughout the application
 */

// Stock threshold
const LOW_STOCK_THRESHOLD = 25;

// Entity status values
const STATUS_ACTIVE = 'active';
const STATUS_INACTIVE = 'inactive';

// Stock movement types
const MOVEMENT_TYPE_IN = 'in';
const MOVEMENT_TYPE_OUT = 'out';
const MOVEMENT_TYPE_ADJUSTMENT = 'adjustment';

// File upload constants
const MAX_IMAGE_SIZE = 5242880; // 5MB in bytes
const ALLOWED_IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif'];
const ALLOWED_IMAGE_MIME_TYPES = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];

// Pagination defaults
const DEFAULT_ITEMS_PER_PAGE = 16;
const ITEMS_PER_PAGE_OPTIONS = [8, 16, 32, 64];

// Validation limits
const MIN_NAME_LENGTH = 2;
const MAX_NAME_LENGTH = 255;
const MIN_PASSWORD_LENGTH = 6;
const MAX_PASSWORD_LENGTH = 255;
