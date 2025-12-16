# Variable Products - WooCommerce Style Implementation

This inventory system now supports **Variable Products** with attributes and variations, following WooCommerce logic.

## Features Implemented

### 1. Database Schema

Created 5 new tables to support variable products:

- `product_attributes` - Stores global attributes (Size, Color, etc.)
- `product_attribute_terms` - Stores attribute values (Small, Medium, Large)
- `product_variation_attributes` - Links attributes to products
- `product_variations` - Stores individual product variations
- `product_variation_attribute_values` - Links attribute values to variations

### 2. User Interface

- **Dynamic Tab**: "Variations" tab appears automatically when "Variable Product" is selected from the Product Type dropdown
- **Attributes Section**: Add custom attributes with multiple values
- **Variations Section**:
  - Manually add individual variations
  - Auto-generate all possible combinations from attributes
  - Collapsible variation cards for easy management

### 3. Functionality

#### Creating a Variable Product

1. **Navigate to Products > Add New Product**

2. **Set Product Type**:

   - In the "Advanced" tab (WooCommerce mode) or product form
   - Select "Variable Product" from the dropdown
   - The "Variations" tab will appear automatically

3. **Add Attributes** (in Variations tab):

   - Click "Add Attribute"
   - Enter attribute name (e.g., "Size", "Color", "Material")
   - Enter values separated by pipe `|` (e.g., `Small | Medium | Large`)
   - Check "Used for variations" to make it available for variations
   - Check "Visible on product page" to display on frontend
   - Add as many attributes as needed

4. **Generate or Add Variations**:

   **Option A - Auto-Generate**:

   - Click "Generate Variations" button
   - System creates all possible combinations automatically
   - Example: 3 sizes × 3 colors = 9 variations

   **Option B - Manual**:

   - Click "Add Variation" button
   - Select attribute values from dropdowns
   - Fill in price, stock, and other details

5. **Configure Each Variation**:

   - Click on a variation to expand it
   - Set unique properties:
     - SKU (optional)
     - Regular Price (required)
     - Sale Price (optional)
     - Stock Quantity (required)
     - Stock Status
     - Dimensions (Weight, Length, Width, Height)
     - Description
   - Toggle "Enabled" to activate/deactivate

6. **Save the Product**

#### Editing a Variable Product

1. Go to Products list and click Edit on a variable product
2. The Variations tab will automatically show with existing attributes and variations
3. You can:
   - Add new attributes
   - Modify existing variations
   - Add new variations
   - Remove variations
   - Change any variation properties

## Example Use Cases

### Example 1: T-Shirt with Size and Color

```
Attributes:
- Size: Small | Medium | Large | XL
- Color: Red | Blue | Black | White

Generate Variations → Creates 16 variations (4 sizes × 4 colors)

Each variation can have:
- Different price
- Different stock level
- Different SKU
```

### Example 2: Shoes with Size

```
Attributes:
- Size: 6 | 7 | 8 | 9 | 10 | 11 | 12

Generate Variations → Creates 7 variations

Configure each:
- Size 6: $89.99, Stock: 10
- Size 7: $89.99, Stock: 15
- Size 8: $89.99, Stock: 20
...
```

### Example 3: Laptop with RAM and Storage

```
Attributes:
- RAM: 8GB | 16GB | 32GB
- Storage: 256GB SSD | 512GB SSD | 1TB SSD

Generate Variations → Creates 9 variations

Configure pricing tiers:
- 8GB + 256GB: $999
- 16GB + 512GB: $1,299
- 32GB + 1TB: $1,799
```

## Technical Details

### Models

- **ProductAttribute**: Handles all attribute and variation operations
  - Create/Read/Update/Delete attributes
  - Manage attribute terms
  - Handle product variations
  - Link attributes to products

### Controller

- **ProductController**: Extended to handle variable products
  - `handleVariableProduct()`: Processes attributes and variations on save
  - Integrates with existing create/update workflows
  - Auto-loads variations on edit page

### JavaScript

- **variable-product-manager.js**: Client-side logic
  - Dynamic tab creation
  - Attribute management
  - Variation generation
  - Form population on edit

### CSS

- **variable-products.css**: Styling for variation UI
  - Clean, modern design
  - Responsive layout
  - Smooth animations
  - Collapsible sections

## Database Tables Structure

### product_attributes

- Stores global attributes that can be reused across products
- Each user has their own attributes

### product_variations

- Child records of parent product
- Contains all variation-specific data (price, stock, SKU, etc.)
- Inherits general properties from parent product

### Relationships

```
products (parent)
  └─ product_variation_attributes (links)
      └─ product_attributes
          └─ product_attribute_terms
  └─ product_variations
      └─ product_variation_attribute_values
```

## WooCommerce Integration

When WooCommerce is enabled:

- Variable products can be synced to WooCommerce
- All variations are pushed to WooCommerce API
- Bidirectional sync maintains consistency
- Webhooks update local variations when WooCommerce changes

## Best Practices

1. **Attribute Naming**: Use clear, consistent names (Size, Color, not s, col)
2. **Value Formatting**: Use pipe separator `|` with spaces for readability
3. **Price Strategy**: Set base price on parent, variations can override
4. **Stock Management**: Track stock at variation level for accurate inventory
5. **SKUs**: Use meaningful SKUs (e.g., `TSHIRT-RED-M` for T-Shirt Red Medium)
6. **Variation Limit**: Be cautious with too many attributes (3 attributes × 5 values each = 125 variations)

## Troubleshooting

### Variations tab doesn't appear

- Check that Product Type is set to "Variable"
- Ensure JavaScript file is loaded (check browser console)

### Variations not saving

- Check browser console for JavaScript errors
- Verify all required fields are filled (Regular Price, Stock Quantity)
- Check server error logs in `/Applications/XAMPP/xamppfiles/logs/`

### Can't generate variations

- Ensure at least one attribute is marked as "Used for variations"
- Attributes must have values entered
- Check console for error messages

## Files Modified/Created

### New Files:

- `/scripts/create_variable_product_tables.php` - Database setup
- `/app/Models/ProductAttribute.php` - Attribute/variation model
- `/public/js/variable-product-manager.js` - Frontend logic
- `/public/css/variable-products.css` - Styling

### Modified Files:

- `/app/Controllers/ProductController.php` - Added variation handling
- `/app/Views/products/new.php` - Added JS/CSS includes
- `/app/Views/products/edit.php` - Added data loading and includes

## Future Enhancements

Potential improvements:

- Bulk edit variations
- Import/export variations via CSV
- Variation images
- Default variation selection
- Variation-specific descriptions and images
- Clone variation feature
- Min/max purchase quantities per variation
