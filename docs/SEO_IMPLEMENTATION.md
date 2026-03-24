# SEO Implementation for Doctor Profiles

## Overview
This document describes the SEO implementation for MyMediQ doctor profiles to ensure Google can discover, crawl, and index doctor pages effectively.

## ✅ Implemented Features

### 1. **SEO-Friendly URLs with Slugs**
- **Format**: `/doctor/dr-name-specialization` or `/doctors/dr-name-specialization`
- **Examples**:
  - `/doctor/dr-prashant-shah-cardiology`
  - `/doctor/dr-puru-koirala-pulmonologist`

**Benefits**:
- Human-readable URLs
- Includes doctor name and specialization
- Better for search engine rankings
- Easy to share on social media

### 2. **Database Schema**
**Added Column**:
```sql
ALTER TABLE employees 
ADD COLUMN slug VARCHAR(255) NULL UNIQUE AFTER employee_id,
ADD INDEX idx_slug (slug);
```

**Auto-Generation**:
- Slug automatically generated when adding/editing doctors
- Database triggers ensure uniqueness
- Format: `dr-firstname-lastname-specialization`

### 3. **URL Rewrite Rules** (.htaccess)
```apache
# SEO-friendly doctor profile URLs
RewriteRule ^doctor/([a-z0-9-]+)/?$ public/doctor-profile.php?slug=$1 [L,QSA]
RewriteRule ^doctors/([a-z0-9-]+)/?$ public/doctor-profile.php?slug=$1 [L,QSA]
```

**Supports**:
- `/doctor/slug` (singular)
- `/doctors/slug` (plural)
- Both work interchangeably

### 4. **Meta Tags & SEO Optimization**

#### Page Title
```php
Dr. [Name] - [Department] - MyMediQ HMIS
```

#### Meta Description
```php
Book an appointment with Dr. [Name], [Specialization] with [X]+ years of experience at [Hospital Name]
```

#### Keywords
Automatically generated from:
- Doctor name
- Specialization
- Department
- Hospital name

#### Canonical URL
```html
<link rel="canonical" href="https://yourdomain.com/doctor/dr-name-specialization">
```

### 5. **Open Graph / Social Media Tags**
```html
<meta property="og:type" content="profile">
<meta property="og:url" content="...">
<meta property="og:title" content="...">
<meta property="og:description" content="...">
<meta property="og:image" content="[doctor profile picture]">
```

**Platforms Supported**:
- Facebook
- LinkedIn
- Twitter/X
- WhatsApp
- All platforms using Open Graph protocol

### 6. **Schema.org Structured Data (JSON-LD)**
```json
{
  "@context": "https://schema.org",
  "@type": "Physician",
  "name": "Dr. Name",
  "email": "email@example.com",
  "image": "profile_picture.jpg",
  "medicalSpecialty": "Cardiology",
  "yearsOfExperience": 15,
  "worksFor": {
    "@type": "Hospital",
    "name": "MyMediQ HMIS"
  },
  "url": "https://yourdomain.com/doctor/dr-name-cardiology"
}
```

**Benefits**:
- Rich snippets in Google search results
- Knowledge panel eligibility
- Enhanced search appearance
- Better click-through rates

### 7. **XML Sitemap for Doctors**
**File**: `/public/sitemap-doctors.xml.php`

**Features**:
- Automatically lists all active doctors
- Includes last modified dates
- Priority and change frequency settings
- Updates dynamically as doctors are added/removed

**Access URL**:
```
http://yourdomain.com/mymediq/public/sitemap-doctors.xml.php
```

### 8. **Robots.txt**
**File**: `/robots.txt`

```
User-agent: *

# Allow doctor profiles
Allow: /mymediq/doctor/
Allow: /mymediq/doctors/
Allow: /mymediq/public/book-appointment

# Sitemap
Sitemap: http://yourdomain.com/mymediq/public/sitemap-doctors.xml.php
```

### 9. **Automatic Slug Generation**
**Triggers Created**:
- `before_employee_insert_slug` - Generates slug on INSERT
- `before_employee_update_slug` - Updates slug on name change

**Helper Functions** (`includes/slug_helper.php`):
- `generateSlug($text, $prefix)` - Create URL-friendly slug
- `generateDoctorSlug($pdo, $name, $id, $specialization)` - Generate unique doctor slug
- `getDoctorProfileUrl($doctor)` - Get full profile URL

## 🚀 How to Use

### For New Doctors
Slugs are **automatically generated** when adding new doctors through the HR system. No manual intervention needed.

### For Existing Doctors
Run the regeneration script:
```bash
php database/regenerate_slugs.php
```

### Manually Generate Slug
```php
require_once 'includes/slug_helper.php';
$slug = generateDoctorSlug($pdo, "Dr. John Smith", $employeeId, "Cardiology");
updateEmployeeSlug($pdo, $employeeId, $slug);
```

## 📊 Google Search Console Setup

### 1. Submit Sitemap
1. Go to Google Search Console
2. Select your property
3. Navigate to: **Sitemaps**
4. Add new sitemap: `https://yourdomain.com/mymediq/public/sitemap-doctors.xml.php`
5. Click Submit

### 2. Request Indexing
For immediate indexing:
1. Go to **URL Inspection** tool
2. Enter doctor profile URL
3. Click **Request Indexing**

### 3. Monitor Performance
Check these reports:
- **Coverage** - See which pages are indexed
- **Performance** - Track impressions and clicks
- **Enhancements** - Check structured data validity

## 🔍 Testing & Validation

### 1. Test URL Rewrites
```bash
# Should work
http://localhost/mymediq/doctor/dr-prashant-shah-cardiology

# Should also work (with ID fallback)
http://localhost/mymediq/public/doctor-profile.php?id=1
```

### 2. Validate Structured Data
**Tools**:
- Google Rich Results Test: https://search.google.com/test/rich-results
- Schema.org Validator: https://validator.schema.org/

**Steps**:
1. Visit your doctor profile page
2. Copy the full URL
3. Paste into validation tool
4. Check for errors

### 3. Check Meta Tags
**Tools**:
- Facebook Debugger: https://developers.facebook.com/tools/debug/
- Twitter Card Validator: https://cards-dev.twitter.com/validator
- LinkedIn Post Inspector: https://www.linkedin.com/post-inspector/

### 4. Verify Sitemap
Visit: `http://localhost/mymediq/public/sitemap-doctors.xml.php`

Should show XML with all doctor URLs.

## 📈 SEO Best Practices

### ✅ Implemented
- [x] SEO-friendly URLs
- [x] Unique meta descriptions
- [x] Canonical URLs
- [x] Schema.org markup
- [x] XML sitemap
- [x] Robots.txt
- [x] Open Graph tags
- [x] Mobile-responsive design
- [x] Fast page load
- [x] Clean URL structure

### 🎯 Additional Recommendations

1. **Add Doctor Ratings/Reviews**
   - Implement review system
   - Add AggregateRating schema
   - Display star ratings in search results

2. **Create Doctor Blog/Articles**
   - Health tips from doctors
   - Link to doctor profiles
   - Improve domain authority

3. **Local SEO**
   - Add LocalBusiness schema
   - Include hospital address
   - Add Google Maps integration

4. **Performance Optimization**
   - Compress images
   - Enable caching
   - Use CDN for static assets

5. **Internal Linking**
   - Link related specializations
   - Department pages linking to doctors
   - Breadcrumb navigation

## 🔧 Maintenance

### Monthly Tasks
- [ ] Regenerate slugs if bulk updates made
- [ ] Check Google Search Console for errors
- [ ] Validate structured data
- [ ] Monitor page load times

### When Adding New Doctors
✅ Nothing required - automatic!

### When Updating Doctor Names
✅ Slug automatically updates via trigger

### When Deleting Doctors
- Slug remains in database (soft delete)
- 301 redirect to booking page (can be implemented)

## 📝 Files Created/Modified

### New Files
- `/includes/slug_helper.php` - Slug generation functions
- `/database/add_slug_column.sql` - Database schema update
- `/database/regenerate_slugs.php` - Bulk slug regeneration
- `/database/create_slug_triggers.sql` - Auto-generation triggers
- `/public/sitemap-doctors.xml.php` - XML sitemap
- `/robots.txt` - Search engine directives
- `/docs/SEO_IMPLEMENTATION.md` - This file

### Modified Files
- `/.htaccess` - URL rewrite rules
- `/public/doctor-profile.php` - SEO meta tags, slug support
- `/public/book-appointment.php` - Slug URLs in links

## 🎓 Additional Resources

### Google Documentation
- [SEO Starter Guide](https://developers.google.com/search/docs/beginner/seo-starter-guide)
- [Structured Data Guidelines](https://developers.google.com/search/docs/appearance/structured-data/intro-structured-data)
- [Sitemap Protocol](https://www.sitemaps.org/protocol.html)

### Schema.org
- [Physician Schema](https://schema.org/Physician)
- [Medical Organization](https://schema.org/MedicalOrganization)
- [AggregateRating](https://schema.org/AggregateRating)

## 💡 Example URLs

### Before SEO Implementation
```
http://localhost/mymediq/public/doctor-profile.php?id=1
http://localhost/mymediq/public/doctor-profile.php?id=4
```

### After SEO Implementation
```
http://localhost/mymediq/doctor/dr-prashant-shah-cardiology
http://localhost/mymediq/doctor/dr-puru-koirala-pulmonologist
```

**Benefits**:
- 📈 Better rankings
- 🔗 More shareable
- 👥 Higher click-through rate
- 🎯 Better user experience

## ✨ Summary

Your doctor profiles are now **fully optimized for Google search**:

✅ Clean, descriptive URLs  
✅ Rich meta tags  
✅ Structured data markup  
✅ XML sitemap  
✅ Social media optimization  
✅ Automatic slug generation  
✅ Mobile-friendly  

**Next Steps**:
1. Submit sitemap to Google Search Console
2. Request indexing for key pages
3. Monitor search performance
4. Consider adding reviews/ratings

---

**Questions?** Contact your development team or refer to the helper functions in `/includes/slug_helper.php`.
