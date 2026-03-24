# SEO Quick Reference Card

## 📋 URLs Overview

### Old Format (Still Works)
```
http://localhost/mymediq/public/doctor-profile.php?id=1
```

### New SEO-Friendly Format (Recommended)
```
http://localhost/mymediq/doctor/dr-prashant-shah-cardiology
```

## 🔗 Important URLs

| Purpose | URL |
|---------|-----|
| Doctor Sitemap | `http://localhost/mymediq/public/sitemap-doctors.xml.php` |
| Book Appointment | `http://localhost/mymediq/public/book-appointment` |
| Robots.txt | `http://localhost/mymediq/robots.txt` |
| Dr. Prashant Shah | `http://localhost/mymediq/doctor/dr-prashant-shah-cardiology` |
| Dr. Puru Koirala | `http://localhost/mymediq/doctor/dr-puru-koirala-pulmonologist` |

## ⚙️ Management Commands

### Regenerate All Slugs
```bash
php database/regenerate_slugs.php
```

### Create Database Triggers
```bash
mysql -u root mymediqnew < database/create_slug_triggers.sql
```

### Add Slug Column (First Time)
```bash
mysql -u root mymediqnew < database/add_slug_column.sql
```

## 🧪 Testing Checklist

- [ ] Visit doctor profile with slug URL
- [ ] Check page source for meta tags
- [ ] Verify Schema.org JSON-LD is present
- [ ] Test sitemap XML output
- [ ] Confirm Open Graph tags
- [ ] Test on mobile device
- [ ] Share URL on social media (test OG image)
- [ ] Validate structured data: https://search.google.com/test/rich-results

## 📊 Google Search Console Setup

1. **Add Property**: https://search.google.com/search-console
2. **Verify Ownership**: Upload HTML file or use DNS verification
3. **Submit Sitemap**: 
   - Go to Sitemaps section
   - Enter: `https://yourdomain.com/mymediq/public/sitemap-doctors.xml.php`
4. **Request Indexing**: URL Inspection tool → Request Indexing

## 🎯 SEO Features Included

✅ SEO-friendly URLs with slugs  
✅ Auto-generated slugs (database triggers)  
✅ Unique meta descriptions  
✅ Canonical URLs  
✅ Open Graph tags (Facebook, LinkedIn, Twitter)  
✅ Schema.org Physician markup  
✅ XML sitemap  
✅ Robots.txt  
✅ Mobile responsive  
✅ Click-to-book functionality  

## 🔍 What Google Sees

**Title**: Dr. Prashant Shah - Cardiology - MyMediQ HMIS

**Description**: Book an appointment with Dr. Prashant Shah, specialist in Cardiology with 15+ years of experience at MyMediQ HMIS

**URL**: /mymediq/doctor/dr-prashant-shah-cardiology

**Structured Data**: Physician schema with name, specialty, experience, hospital

## 💡 Pro Tips

1. **Keep slugs clean**: Automatically handled by triggers
2. **Update regularly**: Slugs auto-update when names change
3. **Monitor GSC**: Check for errors weekly
4. **Test sharing**: Use Facebook Debugger before sharing
5. **Mobile first**: All pages are mobile-optimized

## 📞 Support

- Documentation: `/docs/SEO_IMPLEMENTATION.md`
- Helper Functions: `/includes/slug_helper.php`
- Database Scripts: `/database/` directory

---

**Last Updated**: December 9, 2025  
**Version**: 1.0
