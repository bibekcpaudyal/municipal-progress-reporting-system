# सन्दकपुर गाउँपालिका प्रगति व्यवस्थापन प्रणाली

नेपालका स्थानीय तह (नगरपालिका/गाउँपालिका) का विषयगत शाखाहरूको आवधिक भौतिक तथा वित्तीय प्रगति विवरण सङ्कलन, अनुगमन, एकीकृत प्रतिवेदन निर्माण तथा प्रिन्ट/एक्सपोर्टका लागि तयार गरिएको Production-Ready वेब प्रणाली।

## मुख्य विशेषताहरू (Features)

### प्रशासक मोड्युल (Admin Module)
- **मुख्य ड्यासबोर्ड:** कुल शाखा, प्रयोगकर्ता, पेस भएका प्रतिवेदन र कुल खर्च रकमको सारांश तथा Read-Only दृश्य।
- **शाखा, आर्थिक वर्ष र प्रतिवेदन अवधि व्यवस्थापन:** सक्रिय/निष्क्रिय नियन्त्रणसहित सोही पेजमा थप, सम्पादन र हटाउने सुविधा।
- **प्रगति ढाँचा निर्माण (Template Builder):** शाखागत JSON स्किमा स्तम्भ थप्ने, अनिवार्य (`*`) तोक्ने र व्यक्तिगत शाखाका स्तम्भ हटाउने सुविधा।
- **एकीकृत प्रतिवेदन र एक्सपोर्ट:** सक्रिय आर्थिक वर्ष र अवधि स्वतः चयन हुने, आधिकारिक लेटरहेडसहित Print/PDF र Word (`.docx`) एक्सपोर्ट।
- **सूचना प्रसारण र प्रयोगकर्ता व्यवस्थापन:** शाखागत वा सामूहिक निर्देशन सूचना प्रसारण तथा bcrypt ह्यास पासवर्डसहित प्रयोगकर्ता व्यवस्थापन।

### शाखा मोड्युल (Branch Module)
- **सुरक्षित लगइन र शाखा प्रोफाइल:** सक्रिय अवधि ब्यानर, प्रशासकीय निर्देशन सूचना, पासवर्ड परिवर्तन सुविधा र पुराना प्रतिवेदनहरूको Read-Only इतिहास।
- **ढाँचा अनुसार प्रविष्टि:** प्रशासकले तोकेको सक्रिय ढाँचामा अनिवार्य (`*`) स्तम्भ प्रमाणीकरणसहित प्रविष्टि।
- **खुला प्रतिवेदन लेखन:** स्वतन्त्र मोड्युल — खुला पाठ बक्स, आफ्नै तालिका निर्माण (Custom Table Builder), वा दुवै।
- **प्रति अवधि एक प्रतिवेदन नियम:** एउटा आर्थिक वर्ष र अवधिमा एक पटक मात्र पेस गर्न मिल्ने र सक्रिय अवधिको पेस भएको विवरण सम्पादन (Edit) गर्न मिल्ने।

---

## Live Deployment Guide (cPanel + GitHub Auto-Deploy)

### चरण १: cPanel मा MySQL डाटाबेस बनाउनुहोस्
1. cPanel → **MySQL® Databases** खोल्नुहोस्।
2. नयाँ Database र Database User बनाउनुहोस् र User लाई **ALL PRIVILEGES** दिनुहोस्।
3. cPanel → **phpMyAdmin** खोली सो Database मा यस रिपोको `database.sql` फाइल **Import** गर्नुहोस्।

### चरण २: GitHub रिपो cPanel मा जोड्नुहोस्
1. cPanel → **Git™ Version Control** → **Create** मा क्लिक गर्नुहोस्।
2. **Clone URL:** `https://github.com/bibekcpaudyal/municipal-progress-reporting-system.git`
3. **Repository Path:** `/home/<cpanel_user>/repositories/progress-system`
4. रिपो सिर्जना भएपछि **Manage** → **Pull or Deploy** → **Deploy HEAD Commit** मा क्लिक गर्नुहोस् (`.cpanel.yml` ले स्वतः `public_html/` मा deploy गर्छ)।

### चरण ३: Live डाटाबेस क्रेडेंशियल सेट गर्नुहोस् (`config/local.php`)
1. cPanel **File Manager** मा `public_html/config/` भित्र जानुहोस्।
2. `local.example.php` लाई कपी गरेर **`local.php`** नाम दिनुहोस्।
3. आफ्नो वास्तविक cPanel MySQL विवरण भर्नुहोस्:
   ```php
   <?php
   return array(
       'app_env'   => 'production',
       'db_host'   => 'localhost',
       'db_port'   => '3306',
       'db_name'   => 'cpaneluser_mprsdb',
       'db_user'   => 'cpaneluser_dbuser',
       'db_pass'   => 'YourStrongPassword',
       'auto_seed' => false
   );
   ```
*(नोट: `config/local.php` लाई `.gitignore` मा राखिएको छ र `config/.htaccess` ले ब्राउजरबाट प्रत्यक्ष पहुँच रोक्छ।)*

### चरण ४: पहिलो लगइन र पासवर्ड परिवर्तन
`database.sql` इम्पोर्ट गरेपछिका प्रारम्भिक खाताहरू (**लगइन गर्नासाथ माथिको चाबी आइकनबाट पासवर्ड अनिवार्य परिवर्तन गर्नुहोस्!**):
- **Admin:** `admin` / `Admin@2083`
- **Branch Users:** `edu_user`, `health_user`, `agri_user`, `infra_user`, `admin_branch`, `social_user` / `Branch@2083`

---

## Local Development (XAMPP)
1. यो रिपोलाई `C:\xampp\htdocs\` मा क्लोन गर्नुहोस्।
2. XAMPP Control Panel बाट **Apache** र **MySQL** सुरु गर्नुहोस्।
3. ब्राउजरमा खोल्नुहोस् — लोकलमा `config/local.php` नभएमा स्वतः `mprs_db` डाटाबेस बन्छ।
