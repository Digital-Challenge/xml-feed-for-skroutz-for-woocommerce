# Οδηγός υποστήριξης: XML Feed for Skroutz & BestPrice for WooCommerce

Plugin slug και text domain: `xml-feed-for-skroutz-for-woocommerce`. Έκδοση στον κώδικα: 1.2.4. Ελάχιστα: PHP 7.4, WordPress 6.0, WooCommerce 6.5.0. Δημόσιο πρόσθετο στο wordpress.org (υποστήριξη και μέσω του forum).

Ο κώδικας δεν έχει ελληνικά αρχεία μετάφρασης (`.po`): όλα τα μηνύματα της οθόνης είναι αγγλικά και παρατίθενται αυτολεξεί.

Βασικά σημεία:

- Ρυθμίσεις: **Digital Challenge → Skroutz/BestPrice XML** (απαιτεί `manage_options`), αποθήκευση από `options.php`.
- Αρχεία feed: `wp-content/uploads/dc-export-feeds/<feed_type>.xml` και `<feed_type>.xml.zip` (το `skroutz` είναι ο προεπιλεγμένος τύπος), ή, με ιδιωτικό URL (νέες εγκαταστάσεις και όποιοι το ενεργοποίησαν), `skroutz-<16 hex>.xml` και `.xml.zip`. Βλ. "Ιδιωτικό URL του feed: τι λέω στον πελάτη (spec 017)". Το όνομα φακέλου και αρχείου αλλάζει από developer με φίλτρα.
- Logs: WooCommerce → Status → Logs (πηγές στον πίνακα παρακάτω).
- Action Scheduler: ομάδα `dicha_feeds_generation`, hooks `dicha_skroutz_feed_generation` και `dicha_skroutz_feed_monitor`.

## Συμπτώματα, αιτίες, έλεγχοι, λύσεις

### Το κουμπί "Update XML feed" δείχνει "A feed generation is already running"

- Αιτίες, με σειρά πιθανότητας: (1) τρέχει πράγματι άλλη δημιουργία του ίδιου τύπου (προγραμματισμένη, server cron, WP-CLI ή άλλος χρήστης), (2) μια προηγούμενη δημιουργία διακόπηκε (crash, timeout, memory) και άφησε το lock.
- Έλεγχος: στο WooCommerce → Status → Scheduled Actions, ομάδα `dicha_feeds_generation`, δες αν υπάρχει action `in-progress`. Στο log με source `xml-feed-for-skroutz-for-woocommerce` ψάξε τη γραμμή `XML generation skipped for feed type <type>: another generation is already running.` (γράφεται μόνο αν το Log level δεν είναι "No logging"). Το lock είναι η option `dicha_skroutz_feed_generation_lock_<feed_type>` (τιμή `timestamp:token`).
- Λύση: περίμενε. Το lock θεωρείται ληγμένο μετά από 30 λεπτά (1800 s) και την επόμενη προσπάθεια το αναλαμβάνει αυτόματα. Μόνο developer σβήνει την option του lock, και μόνο αν είναι βέβαιο ότι δεν τρέχει τίποτα.
- Κλιμάκωση: αν επανέρχεται συνεχώς, ελέγχεις memory limit και PHP errors και μετά developer.

### Το server cron script τερματίζει με exit code 1

- Το `includes/dicha-skroutz-feed-create-cron.php` τυπώνει `A feed generation is already running. Please try again in a few minutes.` και βγαίνει με κωδικό 1 όταν τρέχει ήδη δημιουργία του ίδιου τύπου. Δεν είναι σφάλμα του script.
- Έλεγχος: επικαλύπτονται δύο cron jobs, ή το server cron με το WP Cron schedule. Λύση: άφησε μόνο ένα, ή βάλε "No WP Cron" όταν υπάρχει server cron. Αν ο κωδικός 1 εμφανίζεται σπάνια, αγνόησέ τον.
- Αν το script τυπώνει `Error: Could not locate wp-load.php. Ensure the WordPress root folder is accessible.`, η διαδρομή ή τα δικαιώματα του hosting είναι λάθος. Το script δουλεύει μόνο από γραμμή εντολών (αλλιώς: `Nice try, but this script can only be run from the command line.`).

### Το feed δεν ανανεώνεται αυτόματα

- Αιτίες: WP Cron schedule σε "No WP Cron" χωρίς server cron, το WP Cron δεν τρέχει (χαμηλή επισκεψιμότητα, `DISABLE_WP_CRON`), πρόβλημα Action Scheduler.
- Έλεγχος: option `dicha_skroutz_feed_cron` (πίνακας `h`, `m`), Scheduled Actions για `dicha_skroutz_feed_generation`, **Last XML feed generated at:** στη σελίδα ρυθμίσεων (option `dicha_skroutz_feed_last_run`, UTC timestamp).
- Λύση: η αποθήκευση των ρυθμίσεων (ή αλλαγή της option `dicha_skroutz_feed_cron` από WP-CLI) ξαναπρογραμματίζει το action. Για μεγάλα καταστήματα προτείνεται server cron. Όταν το monitor είναι ενεργό και το feed δεν έχει ανανεωθεί πάνω από το όριο, το πρόσθετο προσπαθεί μόνο του να ξαναπρογραμματίσει το action.

### "XML feed generation failed. Enable and then check plugin logs for more details."

- Αιτίες: αδυναμία δημιουργίας φακέλου `uploads/dc-export-feeds`, αδυναμία εγγραφής ή μετονομασίας αρχείου (δικαιώματα, χώρος), τελείωσε η μνήμη.
- Έλεγχος: Log level "Basic logging" ή "Full logging", νέα δημιουργία, και στο log η γραμμή `XML file generation failed. Errors: ...` (source: με Basic logging `xml-feed-for-skroutz-for-woocommerce`, ένα αρχείο ανά ημέρα· με Full logging `xml-feed-for-skroutz-for-woocommerce-<HHMM>`, ένα αρχείο ανά δημιουργία) με ένα από:
  - `Could not create folder <path> inside /uploads/`
  - `Could not create the file: <path>`
  - `Could not create the file: <path>.zip` (το τυχαίο κομμάτι του ιδιωτικού ονόματος φαίνεται ως `[hidden]`, π.χ. `skroutz-[hidden].xml`: ούτε το log ούτε τα στατιστικά ούτε το `get-last-errors` το δείχνουν)
  - `The feed is not valid XML, the previous file is kept` (βλ. το σύμπτωμα "Το feed δεν ανανεώθηκε και το log λέει ότι δεν είναι έγκυρο XML")
- Λύση: δικαιώματα φακέλου uploads, ελεύθερος χώρος, memory limit (ελάχιστο 256MB, προτείνεται 512MB+). Το αρχείο γράφεται πρώτα σε προσωρινό αρχείο και μετονομάζεται, οπότε το προηγούμενο feed μένει άθικτο όταν αποτύχει.
- Hosting όπου το WordPress γράφει αρχεία με FTP (ζητά στοιχεία FTP για ενημερώσεις): η μετονομασία του PHP μπορεί να μην πετυχαίνει. Το πρόσθετο δοκιμάζει τότε και τη μέθοδο αρχείων του WordPress (`FS_METHOD`, με τα στοιχεία που έχει ήδη το site) και το feed ανανεώνεται κανονικά. Αν και τα δύο αποτύχουν, η δημιουργία αποτυγχάνει με `Could not create the file: ...` και το προηγούμενο feed μένει. Όρια: αν η PHP δεν μπορεί να γράψει στον φάκελο, δεν δημιουργείται το zip ούτε το αντίγραφο του παλιού URL (το τελευταίο αναφέρει δικό του σφάλμα, `Could not update the old feed file`). Σε FTP ο server μπορεί να αρνηθεί να αντικαταστήσει υπάρχον αρχείο (δεν έχει επαληθευτεί ανά server): το feed μένει στην προηγούμενη έκδοση, ζήτα από το hosting άλλη μέθοδο ή κλιμάκωσε σε developer. Σε SSH2 το παλιό αρχείο σβήνεται λίγο πριν τη μετονομασία.
- Κλιμάκωση: αν δεν βρίσκεται αιτία στα logs, developer.

### Το feed δεν ανανεώθηκε και το log λέει "The feed is not valid XML, the previous file is kept"

- Τι βλέπει ο πελάτης: το κουμπί "Update XML feed" ή το monitor δείχνει αποτυχία (`XML feed generation failed. Enable and then check plugin logs for more details.`), και το `skroutz.xml` μένει το παλιό (η ημερομηνία του δεν αλλάζει). Το Skroutz συνεχίζει να διαβάζει το προηγούμενο έγκυρο αρχείο.
- Τι σημαίνει: το XML που χτίστηκε δεν φορτώνεται από το libxml, άρα δεν γράφεται. Το μήνυμα μπαίνει στη λίστα `XML file generation failed. Errors: ...` (critical· source `xml-feed-for-skroutz-for-woocommerce` με Basic logging, `xml-feed-for-skroutz-for-woocommerce-<HHMM>` με Full logging) και στο `errors` του `get-generation-stats` (όχι σε προϊόν συγκεκριμένο).
- Σημείωση: από το spec 016 κάθε τιμή του feed καθαρίζεται από χαρακτήρες που το XML δεν επιτρέπει (έλεγχοι εκτός από tab, LF, CR, DEL, U+FFFE, U+FFFF και άκυρα bytes UTF-8, καθένας γίνεται κενό). Οπότε η συνηθισμένη αιτία έχει εξαλειφθεί και το μήνυμα είναι σπάνιο.
- Έλεγχος: ποια τιμή έσπασε το XML. Αν υπάρχει AI, `find-products-missing-data` και `preview-product-entry` για ύποπτα προϊόντα. Ψάξε φίλτρο developer στα `dicha_skroutz_feed_custom_node_data` ή `dicha_skroutz_feed_custom_options` που βάζει τιμές, ή όνομα node/attribute που δεν είναι έγκυρο XML.
- Λύση: διόρθωσε την πηγή (το προϊόν ή το φίλτρο) και ξαναδημιούργησε το feed. Το προηγούμενο αρχείο δεν χάνεται, άρα δεν υπάρχει επείγον για το Skroutz.
- Κλιμάκωση: αν δεν βρεθεί η τιμή, developer με το log και ένα προϊόν που το προκαλεί.

### Προϊόν λείπει από το feed

Σειρά ελέγχου:

0. Αν το επίπεδο AI είναι τουλάχιστον `read`, ξεκίνα με `explain-product` (βλ. "Custom abilities"): δίνει τους λόγους και πού διορθώνονται.
1. Δεν είναι δημοσιευμένο, δεν είναι ορατό στον κατάλογο, είναι εικονικό ή ψηφιακό, ή δεν είναι simple/variable.
2. **Έχει κωδικό πρόσβασης (password-protected).** Από αυτό το branch τέτοια προϊόντα εξαιρούνται πάντα (`has_password => false` στο query). Επαναφορά μόνο από developer με το φίλτρο `dicha_skroutz_feed_product_query_args`.
3. Δεν είναι σε απόθεμα, ή είναι σε backorder και το "Include products on backorder" είναι κλειστό.
4. Εξαιρείται από το "Product categories filter" ή "Product tags filter" (mode Exclude/Include).
5. Διαθεσιμότητα "Hide from XML" (τιμή `5`).
6. Σφάλμα δεδομένων. Με Log level "Full logging", το log έχει `Product nodes with errors:` και λίστα. Κωδικοί:

| Κωδικός | Μήνυμα | Σημασία |
|---|---|---|
| 10-1 | Η κατάσταση αποθέματος της παραλλαγής είναι εξαντλημένη | Παραλλαγή εκτός αποθέματος (δεν γράφεται στο log) |
| 10-2 | Τα προϊόντα σε λίστα αναμονής (backorder) εξαιρούνται από το XML βάσει ρυθμίσεων | Backorder εξαιρείται (δεν γράφεται στο log) |
| 10-4 | Η παραλλαγή έχει εξαιρεθεί λόγω του φίλτρου `dicha_skroutz_feed_exclude_variation_from_xml` | Εξαίρεση από custom κώδικα |
| 20 | Μη έγκυρη τιμή διαθεσιμότητας | Η διαθεσιμότητα δεν είναι από τη λίστα |
| 30 | Η τιμή προϊόντος πρέπει να είναι μεγαλύτερη του 0. | Τιμή 0 ή κενή |
| 40 | Προϊόν χωρίς εικόνα. | Χωρίς εικόνα |
| 50 | Προϊόν χωρίς κατηγορία. | Χωρίς κατηγορία |
| 60 | Απόκρυψη από το XML λόγω ρύθμισης | Διαθεσιμότητα "Hide from XML" |
| 80-1 | Product skipped due to "Any" variations | Παραλλαγή με "Any" τιμή χαρακτηριστικού |
| 80-2 | All "size" variations nodes have errors or are hidden from XML | Όλες οι παραλλαγές μεγέθους έχουν σφάλμα |
| 80-3 | Product variation data has critical errors. Check your product. | Κρίσιμο σφάλμα στις παραλλαγές |
| 90-1 | Η μέθοδος `skroutz_get_quantity` δεν πρέπει να καλείται σε WC_Product_Variable objects | Εσωτερικό σφάλμα (developer) |

Τα ελληνικά μηνύματα είναι δεδομένα του κώδικα και δεν μεταφράζονται.

### Το Season, Size Fit, Author ή Country of Origin δεν φαίνεται στο feed

- Τα τέσσερα πεδία είναι τα nodes `season`, `size_fit`, `author`, `country_of_origin`. Γράφονται **μόνο** όταν το προϊόν έχει τιμή: κενή τιμή σημαίνει ότι το node λείπει, δεν είναι σφάλμα.
- Σειρά ελέγχου: (1) το επίπεδο AI είναι τουλάχιστον `read`: `get-status` → check `optional_fields` (βλ. πίνακα ελέγχων): `off` σημαίνει ότι κανένα πεδίο δεν έχει πηγή, `attention` δείχνει ποιο πεδίο δείχνει σε τίποτα. (2) `list-settings` με `setting` το πεδίο (`season` κλπ.): το `source` είναι `""` (Not used), `attribute`, `meta` ή `text` (το `text` μόνο στο Country of Origin). Χωρίς AI: η option `dicha_skroutz_feed_<πεδίο>` (`php wp-cli option get dicha_skroutz_feed_season --format=json`). (3) Με `source` `attribute`: το slug είναι του Products → Attributes χωρίς `pa_` και υπάρχει (`list-setting-values` με `setting` το πεδίο, `stored[].exists`). Το χαρακτηριστικό πρέπει να είναι πάνω στο **βασικό προϊόν**· αν είναι χαρακτηριστικό παραλλαγών σε variable προϊόν, δεν δίνει τιμή. (4) Με `source` `meta`: το `meta_key` να υπάρχει στο meta του προϊόντος (στο parent για variable)· το meta των παραλλαγών **δεν** διαβάζεται ποτέ. (5) Τίποτα από τα παραπάνω: `preview-product-entry` ή `explain-product` για το προϊόν δείχνει τα nodes όπως θα γραφτούν. (6) Το feed να έχει ξαναδημιουργηθεί μετά την αλλαγή (**Last XML feed generated at:**).
- Αν κάθε πεδίο είναι σωστό και το προϊόν έχει τιμή αλλά το node λείπει, ψάξε φίλτρο developer στο `dicha_skroutz_feed_custom_node_data` (τρέχει μετά από τα τέσσερα) ή στο `dicha_skroutz_feed_custom_options` (κλειδί `optional_fields`).
- Μια τιμή κόβεται στους 1.024 χαρακτήρες πριν γραφτεί. Το πρόσθετο δεν κόβει στο όριο του Skroutz (100 ή 255): το δείχνει η προειδοποίηση `<πεδίο>.max_length` (βλ. "Προειδοποιήσεις κανόνων Skroutz").
- Κλιμάκωση: μόνο αν το node λείπει ενώ η πηγή, το προϊόν και τα φίλτρα είναι σωστά. Αν το Skroutz validator αρνείται το αρχείο λόγω των νέων nodes, developer (το spec 013 το έχει ως ανοιχτό έλεγχο: δεν έχει επαληθευτεί αν το Skroutz δέχεται node σε ένα μόνο προϊόν).

### Το Outlet ή το Expiration Date δεν φαίνεται στο feed (spec 014)

- Τα nodes είναι `outlet` και `expiration_date` (στο τέλος του προϊόντος), και `outlet` μέσα σε `<variation>` μεγέθους. Το `outlet` γράφεται **μόνο** ως `Y`: ένα προϊόν που δεν είναι outlet δεν παίρνει node. Το `N` δεν γράφεται ποτέ.
- Σειρά ελέγχου:
  1. Το προϊόν μπαίνει στο feed; Αν λείπει (χωρίς εικόνα, κωδικός 40, εκτός αποθέματος, φίλτρο, κ.λπ.), δεν γράφονται ούτε τα δύο πεδία του. Δες "Προϊόν λείπει από το feed".
  2. Η πηγή: `get-status` → `optional_fields` ή `list-settings` με `setting` `outlet` / `expiration_date`. Χωρίς AI: `php wp-cli option get dicha_skroutz_feed_outlet --format=json`.
  3. **Η πηγή δεν είναι `plugin_field`.** Οι τιμές του `update-product-fields` και το τετραγωνάκι / η ημερομηνία της καρτέλας Export Feeds διαβάζονται από το feed **μόνο** όταν `source` `plugin_field`. Με `tag` ή `meta` το feed δεν τις διαβάζει (η καρτέλα Export Feeds δεν δείχνει καν τα πεδία). Το preview του `update-product-fields` το λέει με `read_by_feed` `false` και ένα notice.
  4. `source` `tag`: το `tag` είναι ο term id μιας ετικέτας προϊόντος (`list-setting-values` με `setting` `outlet`, `stored[].exists`). Μετράει μόνο το προϊόν, όχι οι παραλλαγές του: η παραλλαγή με ετικέτα δεν γίνεται outlet μόνη της.
  5. `source` `meta`: το `meta_key` υπάρχει στο προϊόν (και στις παραλλαγές για Outlet). Αναγνωρίζονται: outlet `Y`, `Yes`, `1`, `true`, `on`, `Ναι`· όχι outlet `N`, `No`, `0`, `false`, `off`, `Όχι`, `Οχι` (κάθε πεζότητα). Άλλη τιμή (π.χ. `maybe`) αγνοείται, χωρίς προειδοποίηση.
  6. **Ημερομηνία που δεν είναι `YYYY-MM-DD`.** Το feed γράφει ως `YYYY-MM-DD` τα `YYYY-MM-DD`, `YYYYMMDD`, `YYYY-MM-DD HH:MM:SS` (ή με `T`), `YYYY/MM/DD`, `DD/MM/YYYY`, `DD-MM-YYYY`, `DD.MM.YYYY` (πρώτα η ημέρα, ποτέ μήνας πρώτος) και Unix time 9 ή 10 ψηφίων. Μη έγκυρη ημερομηνία (π.χ. `31/02/2027`) ή άλλο κείμενο γράφεται όπως είναι, με προειδοποίηση `expiration_date.date_format`. Η προειδοποίηση φαίνεται στο `preview-product-entry` / `explain-product`. Μια τιμή που ήδη έχει περάσει γράφεται κανονικά.
  7. **Η ημερομηνία είναι σε παραλλαγή.** Το Expiration Date διαβάζεται μόνο από το προϊόν (το parent στα variable), ποτέ από παραλλαγές, και οι παραλλαγές δεν έχουν πεδίο. Το `update-product-fields` με `expiration_date` σε παραλλαγή αρνείται: `Expiration Date is set on the parent product <id>.`
  8. Outlet σε προϊόν με παραλλαγές: αν το προϊόν έχει παραλλαγές μεγέθους, δεν γράφεται `<outlet>` στο προϊόν· κάθε `<variation>` παίρνει `<outlet>Y</outlet>` όταν η δική της τιμή είναι yes, ή όταν δεν έχει δική της ("Same as parent") και το προϊόν είναι outlet. Παραλλαγή με `no` ή χωρίς outlet δεν παίρνει node (ποτέ `N`). Το ίδιο ισχύει για κάθε entry χρώματος που εξάγεται ως δικό του προϊόν. Σε προϊόν χωρίς παραλλαγές μεγέθους, το `<outlet>Y</outlet>` στο προϊόν είναι η τιμή που μοιράζονται όλες οι παραλλαγές της ομάδας όταν όλες έχουν δική τους και συμφωνούν (όλες Yes → `Y`, όλες No → τίποτα), αλλιώς του προϊόντος.
  9. Το feed να έχει ξαναδημιουργηθεί (**Last XML feed generated at:**).
- Αν όλα είναι σωστά αλλά το node λείπει, ψάξε φίλτρο developer στο `dicha_skroutz_feed_custom_node_data` (βλέπει τα νέα κλειδιά, και τα items των παραλλαγών) ή στο `dicha_skroutz_feed_custom_options` (κλειδί `optional_fields`).
- Κλιμάκωση: αν το validator του Skroutz αρνείται το αρχείο λόγω `<outlet>` σε ένα μόνο προϊόν ή `<outlet>Y</outlet>` σε παραλλαγές. Αυτό δεν έχει επαληθευτεί (spec 014, UNVERIFIED): developer.

### Ο πελάτης ρωτά "μπορώ να βάλω πολλά προϊόντα outlet μαζί;"

- Καλύτερος τρόπος: μια ετικέτα προϊόντος και Outlet → Product tag (`update-setting` `outlet` με `source` `tag` και `tag` το id: χρειάζεται ρητό ναι του πελάτη).
- Ο βοηθός μπορεί, στο επίπεδο `read_changes`, να σημειώσει έως 50 προϊόντα ή παραλλαγές ανά κλήση με `update-product-fields`, αλλά το feed τα διαβάζει μόνο όταν η πηγή είναι `plugin_field`. Για περισσότερα, ετικέτα.
- Δεν υπάρχει γρήγορη ή μαζική επεξεργασία, στήλη στη λίστα προϊόντων ούτε εισαγωγή CSV για τα νέα meta (εκτός scope του spec 014).

### Ο βοηθός δεν μπορεί να αλλάξει το outlet ή την ημερομηνία ενός προϊόντος

- `dc_agent_access_denied`: το επίπεδο είναι κάτω από `read_changes` (ή έληξαν οι 24 ώρες). Το αλλάζει μόνο ο πελάτης στη σελίδα **Digital Challenge → AI assistant**.
- Η ability `update-product-fields` δεν εμφανίζεται στο επίπεδο `read`.
- `dicha_skroutz_feed_invalid_items` ή `dicha_skroutz_feed_nothing_to_change`: βλ. "Κωδικοί σφάλματος των abilities". Τίποτα δεν γράφεται όταν ένα στοιχείο είναι άκυρο.
- `dc_preview_invalid`: το token είναι ήδη χρησιμοποιημένο, έληξε (10 λεπτά), η είσοδος άλλαξε, ή άλλαξε το meta ενός από τα προϊόντα μετά το preview. Νέο preview.
- `dc_rate_limited`: έως 20 εγγραφές το λεπτό ανά χρήστη.
- Ο χρήστης να έχει `edit_products` και `edit_post` στο κάθε προϊόν (administrator το έχει).

### Τα Specifications δεν φαίνονται στο feed ή λείπει ένα χαρακτηριστικό (spec 016)

- Το node είναι `specifications` με ένα `<spec name="<label>">` ανά χαρακτηριστικό, **τελευταίο** στο προϊόν (μετά από το `variations` και τα nodes των specs 013 και 014). Γράφεται μόνο όταν υπάρχει τουλάχιστον ένα spec. Στο προϊόν, όχι μέσα σε `<variation>` μεγέθους.
- Σειρά ελέγχου:
  1. Η επιλογή: `list-setting-values` με `setting` `specifications` (`stored[].exists`) ή `get-status` → `optional_fields`. Χωρίς AI: `php wp-cli option get dicha_skroutz_feed_specifications --format=json`. Άδειο ή η option λείπει: δεν γράφεται τίποτα (το feed είναι byte για byte όπως πριν).
  2. Το slug είναι του Products → Attributes χωρίς `pa_` και υπάρχει (`exists` false: το χαρακτηριστικό σβήστηκε, το `get-status` λέει `Specifications: the attribute <slug> does not exist.`). Ένα χαρακτηριστικό που δεν υπάρχει αγνοείται στο feed.
  3. Μόνο έως 10 (`MAX_CHOSEN`). Αν η option κρατά περισσότερα (γράφτηκε με `wp option update`), χρησιμοποιούνται τα 10 πρώτα.
  4. Το προϊόν έχει το χαρακτηριστικό ως **ταξινομία** (attribute του καταλόγου, `pa_<slug>`) και με τιμή. Custom (ανά προϊόν) χαρακτηριστικά δεν διαβάζονται. Τα κρυφά (δεν φαίνονται στη σελίδα προϊόντος) γράφονται.
  5. **Κανόνας παράλειψης.** Το χαρακτηριστικό παραλείπεται σε ένα entry όταν ο κόμβος που το χρησιμοποιεί έχει τιμή σε εκείνο το entry: το είδος που είναι ρυθμισμένο ως Manufacturer, Color ή Size, ή πηγή `attribute` των `season`, `size_fit`, `author`, `country_of_origin`. Αν ο κόμβος μένει κενός (π.χ. Season από χαρακτηριστικό παραλλαγών), το spec γράφεται. Δεν υπάρχει προειδοποίηση για αυτό: δες το `preview-product-entry`.
  6. **Παραλλαγές.** Χαρακτηριστικό που χρησιμοποιείται για παραλλαγές δίνει σε κάθε entry τις τιμές των δικών του παραλλαγών, χωρισμένες με `, `. Παραλλαγή με "Any" δίνει τις τιμές του parent. Στα items μεγέθους δεν γράφεται spec.
  7. Το όνομα του spec είναι το label του Products → Attributes, αυτολεξεί, χωρίς μετάφραση. Δύο χαρακτηριστικά με το ίδιο label δίνουν ένα spec με την τιμή του τελευταίου (το Skroutz κρατά την τελευταία εμφάνιση).
  8. Η τιμή κόβεται στους 1.024 χαρακτήρες. Τιμές με HTML δίνουν προειδοποίηση `specifications.html` (δεν βγάζει το προϊόν από το feed).
  9. Το feed να έχει ξαναδημιουργηθεί (**Last XML feed generated at:**).
- Αν όλα είναι σωστά αλλά το node λείπει, ψάξε φίλτρο developer στο `dicha_skroutz_feed_custom_node_data` (βλέπει το κλειδί `specifications`, ένα όνομα → τιμή) ή στο `dicha_skroutz_feed_custom_options` (κλειδί `specifications`, λίστα slugs).
- Κλιμάκωση: αν το validator του Skroutz (`validator.skroutz.gr`) αρνείται το αρχείο λόγω `<specifications>` σε ένα μέρος των προϊόντων ή λόγω CDATA σε `<spec>` (δεν έχει επαληθευτεί, spec 016). Επίσης αν ο πελάτης ρωτά γιατί το Skroutz δεν δείχνει ένα spec: δεν είναι γνωστό πώς το Skroutz αποφασίζει ότι ένα spec επαναλαμβάνει πεδίο. Developer.

### Η δημιουργία του feed σταματά χωρίς σφάλμα μετά την ενεργοποίηση των πεδίων

- Αιτία: σε πολύ μεγάλο κατάλογο (δεκάδες χιλιάδες προϊόντα και παραλλαγές) τα τέσσερα πεδία αυξάνουν τη μνήμη του βήματος XML (εκτίμηση spec 013: έως περίπου 800 MB με τα τέσσερα πεδία σε 290.000 nodes, περίπου +15-20% του βήματος). Σε hosting με όριο διεργασίας (LVE) ο server μπορεί να σκοτώσει τη διεργασία χωρίς σφάλμα PHP και το lock μένει μέχρι να λήξει (30 λεπτά).
- Έλεγχος: `get-status` (`generation_running`, `feed_fresh`), `get-generation-stats` (`memory_peak_percent`, `result`), `get-last-errors` (`timed_out_by_scheduler`, `job_failed`), τα logs του WooCommerce.
- Λύση: ο πελάτης βάζει `Not used` στα πεδία που δεν χρειάζεται (το πιο φθηνό είναι το Fixed text του Country of Origin, αλλά γράφεται σε κάθε προϊόν), ή το hosting ανεβάζει το όριο μνήμης της διεργασίας. Αποδεκτό κόστος (Theo, spec 013). Κλιμάκωση: developer· ο τρόπος να πέσει η μνήμη (streaming του XML) είναι ξεχωριστό spec (F-UP-013-01).
- Τιμές με χαρακτήρες που το XML δεν επιτρέπει (spec 016) δεν χαλούν το feed (και στα `additional_imageurl`): γίνονται κενό (`Dicha_Skroutz_Feed_Xml_Text::clean()`). Αν παρ' όλα αυτά το XML δεν φορτώνεται, το `skroutz.xml` δεν αντικαθίσταται (`The feed is not valid XML, the previous file is kept`).
- Τα Specifications (spec 016) κοστίζουν περίπου 1,2 KB libxml ανά spec ανά entry. Γι' αυτό υπάρχει όριο 10 χαρακτηριστικών, και η δημιουργία ελευθερώνει το δέντρο SimpleXML πριν χτιστεί το DOM (περίπου −44% στη μνήμη του βήματος XML για κάθε κατάστημα). Αν η δημιουργία σταματά, ο πελάτης μειώνει τα επιλεγμένα Specifications.

### Η διαθεσιμότητα που έβαλε ο πελάτης δεν αποθηκεύεται

- Αιτία: από αυτό το branch αποθηκεύονται μόνο οι τιμές `1`, `2`, `2.5`, `3`, `3.5`, `4`, `5` (και κενό = "Default availability", που σβήνει το meta). Άγνωστη τιμή (π.χ. από εξωτερικό script ή import) αγνοείται σιωπηλά και μένει η προηγούμενη. Ισχύει για product edit, variation, quick edit και bulk edit.
- Έλεγχος: meta `dicha_skroutz_feed_custom_availability` του προϊόντος. Λύση: χρήση τιμής της λίστας. Κλιμάκωση σε developer αν ο import χρησιμοποιεί άλλες τιμές.

### Το feed έχει παλιά τιμή ή λάθος δεδομένα

- Έλεγχος: **Last XML feed generated at:**. Έλεγχος αν το προϊόν έχει "Skroutz Price" (meta `dicha_skroutz_feed_price`, δεν επηρεάζεται από το Global Price Increase), ή custom φίλτρα από developer (π.χ. `dicha_skroutz_feed_custom_price`).
- "Το snippet τιμής σταμάτησε να δουλεύει": σε προϊόν με παραλλαγές με πάνω από μία ομάδα (χρώμα και μέγεθος), η τιμή κάθε ομάδας είναι πλέον η χαμηλότερη τιμή των δικών της παραλλαγών, οπότε ένα `dicha_skroutz_feed_custom_price` που αλλάζει μόνο την τιμή του γονικού προϊόντος δεν την επηρεάζει. Κλιμάκωση σε developer: το snippet πρέπει να αλλάζει και τις παραλλαγές (το φίλτρο τρέχει για καθεμία).
- Λύση: πάτημα "Update XML feed". Αν το Skroutz κρατά παλιά δεδομένα, είναι ζήτημα της πλευράς του.

### Η περιγραφή στο Skroutz δείχνει `[vc_row]` ή άλλο shortcode (spec 018, R36)

- Αιτία: παλιό feed ή περιγραφή που δεν περνά από το πρόσθετο. Από την έκδοση με το spec 018 το `Dicha_Skroutz_Feed_Data_Helper::skroutz_get_description()` αφαιρεί τα tags των shortcodes (όσα είναι εγγεγραμμένα και κάθε `vc_*` του WPBakery, ανοιχτά, κλειστά, αυτοκλειόμενα) και κρατά το κείμενο μέσα τους. Τίποτα δεν εκτελείται ή αποδίδεται (`Dicha_Skroutz_Feed_Shortcode_Text::strip_tags_keep_text()`). Μετά αφαιρούνται τα HTML tags και αποκωδικοποιούνται οι entities μία φορά.
- Έλεγχος: **Last XML feed generated at:** (είναι το feed μετά την ενημέρωση;), πεδίο **Description to display** (ποια περιγραφή διαβάζεται), και αν κάποιο snippet χρησιμοποιεί το φίλτρο `dicha_skroutz_feed_custom_description` (τρέχει πριν την αφαίρεση).
- Λύση: **Update XML feed**. Δεν αφαιρούνται: κείμενο σε αγκύλες που δεν είναι tag (`[1]`, `[new]`) και διπλές αγκύλες (`[[gallery]]`). Κλιμάκωση σε developer αν ένα ξένο shortcode (όχι registered, όχι `vc_*`) μένει στο κείμενο.

### Το όνομα κατηγορίας, χρώματος ή μεγέθους έχει `&amp;` στο feed (spec 018, R35)

- Παλιό bug, διορθωμένο: τα ονόματα κατηγοριών, ομάδων χρώματος και τιμών attributes με `&` έφταναν στο Skroutz ως `&amp;` μέσα σε CDATA. Τώρα αποκωδικοποιούνται μία φορά και φτάνουν ως `&`. Η περιγραφή δεν αποκωδικοποιείται δεύτερη φορά. Το ίδιο δείχνουν πλέον και τα `preview-product-entry`, `explain-product` και οι προειδοποιήσεις τους (βλ. "Τιμές όπως τις γράφει το feed").
- Λύση: **Update XML feed** (το παλιό αρχείο δεν διορθώνεται μόνο του).

### Απλό προϊόν με πολλά μεγέθη: στο feed μπαίνει ένα

- Γνωστή συμπεριφορά, αποδεκτή από τον Theo (spec 018): σε απλό προϊόν κρατιέται μόνο η πρώτη τιμή του μεγέθους. Λύση για τον πελάτη: προϊόν με παραλλαγές.

### Χρήστης δεν βλέπει ή δεν μπορεί να πατήσει το κουμπί

- Η σελίδα και η δημιουργία με το χέρι απαιτούν `manage_options` (administrator). Χωρίς αυτό: `You are not allowed to generate the XML feed.` (HTTP 403). Αν η σελίδα έμεινε ανοιχτή πολύ ώρα, το nonce `dicha_skroutz_feed_create_feed` λήγει και το WordPress δείχνει δικό του μήνυμα: ξαναφόρτωση της σελίδας.
- Λύση: ο πελάτης χρησιμοποιεί λογαριασμό administrator. Δεν δίνουμε δικαιώματα για να παρακαμφθεί ο έλεγχος.

### Save Changes: "Nothing was saved: the form has more fields than the server accepts..."

- Αιτία: το PHP `max_input_vars` (προεπιλογή 1000) κόβει τα τελευταία πεδία του POST. Συμβαίνει όταν είναι επιλεγμένες περίπου 970+ κατηγορίες ή ετικέτες στα φίλτρα. Η φόρμα στέλνει ως τελευταίο πεδίο το κρυφό `dicha_skroutz_feed_form_complete` = `1`. Αν λείπει στο POST του `options.php`, κάθε sanitizer επιστρέφει την αποθηκευμένη τιμή, οπότε **δεν αλλάζει (ούτε σβήνεται) καμία ρύθμιση**, και βγαίνει το σφάλμα με την τρέχουσα τιμή του `max_input_vars`.
- Έλεγχος: η τιμή που γράφει το μήνυμα (`ini_get( 'max_input_vars' )`). `wp option get` των options δείχνει τις προηγούμενες τιμές.
- Λύση: ο πελάτης επιλέγει λιγότερους όρους (π.χ. Include αντί Exclude), ή το hosting ανεβάζει το `max_input_vars` στο 5000. Το πρόσθετο δεν το παρακάμπτει.
- Ισχύει μόνο για τη φόρμα. WP-CLI, κώδικας ή cron δεν επηρεάζονται.
- Κλιμάκωση: αν το σφάλμα βγαίνει με λίγες επιλογές, developer (πιθανό firewall/WAF που κόβει το POST).

### Οι ρυθμίσεις δεν αποθηκεύονται ή ο προγραμματισμός δεν αλλάζει

- Η φόρμα αποθηκεύεται από το `wp-admin/options.php` (option group `dicha_skroutz_feed_option_group`, capability `manage_options`, nonce του WordPress). Δεν υπάρχει πια `admin-post.php?action=save_settings`.
- Αιτίες: λήξη nonce (το WordPress δείχνει δικό του μήνυμα, ξαναφόρτωση σελίδας), λογαριασμός χωρίς `manage_options`, το σφάλμα `max_input_vars` παραπάνω, ή security plugin/WAF που μπλοκάρει το `options.php`.
- Άγνωστη τιμή σε επιλογή (π.χ. `log_level`, `description`, `availability`) αγνοείται και μένει η αποθηκευμένη. Σε λίστες και checkboxes, αν δεν σταλεί τίποτα, αποθηκεύεται κενό (σωστό για ξετσεκαρισμένο checkbox ή άδεια λίστα).
- Έλεγχος προγραμματισμού: Scheduled Actions, ομάδα `dicha_feeds_generation`. Με "Every 6 hours" και λεπτό 45 υπάρχει ένα pending `dicha_skroutz_feed_generation` με schedule `45 */6 * * *`. Με "No WP Cron" κανένα.

### Δεν ήρθε email alert

- Έλεγχος: "Enable Generation Monitor" ενεργό (`dicha_skroutz_feed_monitor_enabled`), έγκυρο email (`dicha_skroutz_feed_monitor_email`), action `dicha_skroutz_feed_monitor` προγραμματισμένο ωριαία, λειτουργία `wp_mail` του site. Η ειδοποίηση στέλνεται όταν το feed δεν έχει ανανεωθεί πάνω από 4 ώρες (φίλτρο `dicha_skroutz_feed_max_hours_before_alert`), μία φορά και μετά κάθε 24 ώρες. Όταν αποκατασταθεί, στέλνεται μήνυμα αποκατάστασης.

### Ο βοηθός AI δεν βλέπει το πρόσθετο ή δεν μπορεί να αλλάξει ρύθμιση

- Αιτίες, με σειρά: (1) το επίπεδο είναι `off` (προεπιλογή) ή `read` ενώ χρειάζεται αλλαγή, ή έληξαν οι 24 ώρες των αλλαγών (το πεδίο γράφει "Now: read only. The 24 hours of changes are over."), (2) WordPress παλιότερο από 6.9 (δεν υπάρχει Abilities API), (3) ο χρήστης του βοηθού δεν έχει `manage_options`, (4) το preview_token έληξε (10 λεπτά) ή η αποθηκευμένη τιμή άλλαξε στο μεταξύ (`dc_preview_invalid`), (5) η τιμή δεν περνά τον έλεγχο της φόρμας (`dc_value_rejected`).
- Έλεγχος: option `dicha_skroutz_feed_agent_access` και `..._until`, το πεδίο στο Digital Challenge → AI assistant, `get-status` → `agent_access`. Προειδοποιήσεις για ανεπίτρεπτη αλλαγή του επιπέδου: WooCommerce → Status → Logs, source `xml-feed-for-skroutz-for-woocommerce`.
- Λύση: ο πελάτης (όχι η υποστήριξη ή ο agent) ανεβάζει το επίπεδο από τη σελίδα. Για κάθε κωδικό δες "Κωδικοί σφάλματος των abilities".
- Κλιμάκωση: αν το επίπεδο είναι σωστό και η ability λείπει από το `wp-abilities/v1`, developer.

### Ο πελάτης ρωτά "ποια προϊόντα δεν έχουν EAN, εικόνα, κατηγορία ή τιμή;"

- Εργαλείο: `find-products-missing-data` (επίπεδο `read`), σελίδα ανά κλήση, `next_cursor` ως `after_id` μέχρι `done` true. Λεπτομέρειες: "Εύρεση προϊόντων με ελλιπή δεδομένα (spec 009)".
- Αν η ability λείπει: το επίπεδο είναι `off` ή το WordPress είναι παλιότερο από 6.9 (δες "Ο βοηθός AI δεν βλέπει το πρόσθετο").
- Αν δίνει `dicha_skroutz_feed_preview_query_widened`: πρόσθετο ή θέμα πελάτη πλαταίνει το query προϊόντων. Λύση από developer, όχι από ρύθμιση.

### Ο πελάτης ρωτά "πόση ώρα και μνήμη παίρνει το feed" ή "πέτυχαν οι τελευταίες δημιουργίες;"

- Εργαλείο: `get-generation-stats` (επίπεδο `read`). Λεπτομέρειες: "Στατιστικά των τελευταίων δημιουργιών feed (spec 010)".
- Χωρίς ability (επίπεδο `off` ή WordPress πριν από 6.9): "Ο βοηθός AI δεν βλέπει το πρόσθετο". Χωρίς AI: option `dicha_skroutz_feed_generation_stats` (`php wp-cli option get dicha_skroutz_feed_generation_stats --format=json`) ή οι γραμμές "Peak memory usage" στα logs.
- `runs` `[]`: καμία δημιουργία δεν έχει τελειώσει από την έκδοση που έφερε τη λειτουργία (παλιότερες δεν καταγράφονται), ή οι δημιουργίες κόβονται πριν τελειώσουν (δες `get-status` και `get-last-errors`).
- `memory_peak_percent` πάνω από περίπου 80: ζήτα από τον πάροχο αύξηση του `memory_limit` του PHP πριν το feed αποτύχει.

### Το get-last-errors δείχνει `timed_out_by_scheduler` ή `job_failed`

- `timed_out_by_scheduler`: ο Action Scheduler έκοψε το action στα 300 s, αλλά το feed φτιάχτηκε (ή φτιάχνεται ακόμα). Έλεγχος: `last_run` στο `get-status`/στη σελίδα ρυθμίσεων. Λύση: καμία. Για μεγάλο κατάλογο σύστησε "No WP Cron" με server cron.
- `job_failed`: πραγματική αποτυχία. Έλεγχος: Scheduled Actions (το `where`), logs (source `xml-feed-for-skroutz-for-woocommerce` με Basic logging, `xml-feed-for-skroutz-for-woocommerce-<HHMM>` με Full logging), και τα συμπτώματα "XML feed generation failed" και "Το feed δεν ανανεώνεται αυτόματα" παραπάνω.

### Ιδιωτικό URL του feed: τι λέω στον πελάτη (spec 017)

Spec: `docs/specs/017-non-guessable-feed-name.md`. Το όνομα του feed παίρνει τυχαίο κομμάτι: `skroutz-<16 lowercase hex>.xml` και `skroutz-<16 hex>.xml.zip` (64 bit). Οι βοηθοί AI το βλέπουν πάντα ως `skroutz-[hidden].xml`. Το κομμάτι είναι η μόνη προστασία του feed: **δεν το γράφεις ποτέ σε ticket, email, chat ή απάντηση βοηθού και δεν το ζητάς από τον πελάτη.** Ο πελάτης το αντιγράφει (κουμπί **Copy URL** δίπλα στο URL) από τη σελίδα **Digital Challenge → Skroutz/BestPrice XML**, ενότητα **XML Feed Tools**, κάτω από το "Submit the following URL to Skroutz or BestPrice:". Στο zip, το αρχείο μέσα στο zip λέγεται πάντα `skroutz.xml` (όχι το ιδιωτικό όνομα). Το **Copy URL** δείχνει "Copied!" για 2 s. Σε σελίδα χωρίς https (ή αν το Clipboard API αποτύχει) αντιγράφει με προσωρινό textarea· αν και αυτό αποτύχει, επιλέγει το URL και γράφει "Press Ctrl+C to copy": ο πελάτης πατά Ctrl+C. Δεν είναι σφάλμα του πρόσθετου.

**Πότε ισχύει.**

- Νέα εγκατάσταση (ενεργοποίηση του πρόσθετου όταν δεν υπάρχει η option `dicha_skroutz_feed_private_file_name`, ούτε `dicha_skroutz_feed_last_run`, ούτε αρχείο `skroutz.xml`): ιδιωτικό από την αρχή, χωρίς ρύθμιση.
- Επανεγκατάσταση (η απεγκατάσταση κρατά τα αρχεία): αν υπάρχει αρχείο `skroutz-<16 hex>.xml` (το νεότερο, από τα πρώτα 50 όνοματα), το πρόσθετο ξαναπαίρνει το τυχαίο κομμάτι από το όνομά του και το URL δεν αλλάζει.
- Υπάρχον κατάστημα (ενημέρωση από παλιά έκδοση): μένει στο `skroutz.xml`. Η ενημέρωση δεν τρέχει ποτέ το activation hook, άρα δεν αλλάζει τίποτα μόνο του. Η ενεργοποίηση ξανά (deactivate/activate) του πρόσθετου σε κατάστημα που έχει ήδη `last_run` ή `skroutz.xml` δεν το αλλάζει.
- Multisite (network activation): αποφασίζει μόνο για το site όπου τρέχει. Τα άλλα μένουν στο παλιό όνομα.
- Άλλαξε το όνομα με το φίλτρο `dicha_skroutz_feed_custom_xml_filename`: δες παρακάτω "Το φίλτρο του όνοματος".

**Οι ενέργειες του πελάτη, με τη σειρά** (όλα στη σελίδα του πρόσθετου):

1. Στην ενότητα **Feed URL**, τσεκάρει **Use a private feed URL** και πατά **Save Changes**. Είναι μονόδρομο: από τη σελίδα, από το `update-setting` και από κώδικα (`pre_update_option_`) δεν γυρνά.
2. Αντιγράφει το νέο URL και **αλλάζει το feed URL στο Skroutz, στο BestPrice και σε κάθε άλλο marketplace ή υπηρεσία που διαβάζει το feed.** Αυτό πρέπει να του το πεις πάντα πριν ενεργοποιήσει.
3. Μέχρι να τα αλλάξει όλα, το παλιό URL (`skroutz.xml` και zip) μένει και ανανεώνεται σε κάθε δημιουργία, ώστε το Skroutz να μην πάρει 404 ή παλιό αρχείο.
4. Όταν όλοι διαβάζουν το νέο URL, πατά **Remove the old URL**. Ο browser ρωτά (αυτολεξεί): `Have you already given the new URL to Skroutz, BestPrice and every other marketplace that reads this feed? The old URL stops working at once. Remove it now?`. Μετά, το κουμπί γίνεται **Change the private URL**.
5. Αν το URL διέρρευσε: **Change the private URL**. Ο browser ρωτά: `The current URL stops working at once, and Skroutz, BestPrice and every other marketplace that reads this feed get an error until you give them the new one. Change it now?`. Το προηγούμενο URL σταματά αμέσως και πρέπει να ξαναδώσει το νέο παντού. Το κουμπί δεν υπάρχει όσο μένει παλιό URL (πρώτα **Remove the old URL**).

Τα δύο κουμπιά είναι admin-post forms (`dicha_skroutz_feed_remove_old_file`, `dicha_skroutz_feed_new_file_key`), μόνο για `manage_options` (αλλιώς 403), με nonce, και **μόνο ανθρώπου**: δεν υπάρχει ability που τα κάνει.

**Επιστροφή στο παλιό όνομα** (μόνο developer ή υποστήριξη, μετά από αίτημα του πελάτη): από τη ρίζα του WordPress, `php wp-cli option delete dicha_skroutz_feed_private_file_name dicha_skroutz_feed_file_key` (σε hosting με `wp`: `wp option delete ...`). Μετά πάτα **Update XML feed**, που γράφει `skroutz.xml`. Τα αρχεία `skroutz-<hex>.xml` μένουν στον φάκελο: σβήνονται με το χέρι (το πρόσθετο δεν τα σβήνει) και **πρέπει να σβηστούν πριν από κάθε νέα ενεργοποίηση ή επανεγκατάσταση του πρόσθετου**, αλλιώς το πρόσθετο ξαναπαίρνει από αυτά το τυχαίο κομμάτι (στην ενεργοποίηση ελέγχεται πρώτα αν υπάρχει ιδιωτικό αρχείο). Ο πελάτης πρέπει να βάλει ξανά το `skroutz.xml` σε όλα τα marketplaces. Δες και το αντίστοιχο σύμπτωμα παρακάτω.

### Το Skroutz ή το BestPrice δεν διαβάζει το feed μετά το ιδιωτικό URL

- Αιτίες, με σειρά: (1) ο πελάτης δεν άλλαξε ακόμα το URL στο marketplace, και μετά είπε "Remove the old URL" ή "Change the private URL" (το παλιό URL δίνει 404), (2) το νέο URL δεν έχει ακόμα αρχείο: νέα εγκατάσταση χωρίς δημιουργία, ή host χωρίς hard links, (3) "Change the private URL" με `changed_partly`, (4) λάθος αντιγραφή του URL ή δόθηκε το URL του `.xml` ενώ το Skroutz έχει το zip (ή αντίστροφα).
- Έλεγχος: `get-status` → check `feed_url` και `details.feed_file_name` (`private_file_ready`, `old_urls`, `folder_protected`). Στη σελίδα: το μήνυμα κάτω από το URL (βλ. πίνακα "Ειδοποιήσεις"). Στον φάκελο `wp-content/uploads/dc-export-feeds/`: αρχεία `skroutz-<16 hex>.xml` και `.xml.zip`. Το URL το ανοίγει ο ίδιος ο πελάτης, όχι εσύ.
- Λύση: αν `private_file_ready` false, ο πελάτης πατά **Update XML feed**. Αν το URL αλλάχτηκε με "Change the private URL", πρέπει να το ξαναδώσει παντού. Δεν υπάρχει ανάκτηση του προηγούμενου URL από τη σελίδα.
- Κλιμάκωση: αν ο φάκελος δεν γράφεται ή τα αρχεία δεν δημιουργούνται (log `Could not create the file: ...`), developer.

### Το κουμπί "Remove the old URL" ή το "Change the private URL" δεν εμφανίζεται

Η σελίδα δείχνει, με αυτή τη σειρά, μόνο ένα από τα παρακάτω (πρώτο που ισχύει):

0. Ιδιωτικό, χωρίς φίλτρο, χωρίς παλιά αρχεία και χωρίς έγκυρο τυχαίο κομμάτι: `The private URL has no random part yet, so the feed is written to the guessable name. Create a new private URL.` και κουμπί **Change the private URL** (ερώτηση: `Skroutz, BestPrice and every other marketplace that reads this feed need the new URL once it is created. Create it now?`). Αυτό ισχύει πριν από το 1.
1. Ιδιωτικό, χωρίς φίλτρο, και το ιδιωτικό αρχείο δεν υπάρχει: `The file at this URL is created at the next generation (Update XML feed above).` Κανένα κουμπί. Ο πελάτης πατά **Update XML feed**. (Το "Remove the old URL" δεν επιτρέπεται όσο δεν υπάρχει το ιδιωτικό αρχείο: θα έμενε το feed χωρίς αρχείο.)
2. Μένουν παλιά αρχεία: προειδοποίηση με τα παλιά URL και κουμπί **Remove the old URL**. "Παλιό αρχείο" είναι το `<όνομα>.xml` ή το `<όνομα>.xml.zip`: ένα ξεχασμένο zip μόνο του (χωρίς το `.xml`) κρατά πλέον την προειδοποίηση και το κουμπί, το `get-status` δείχνει `feed_url` `attention`, και το **Change the private URL** περιμένει μέχρι να σβηστεί. Το κείμενο της προειδοποίησης μένει ίδιο και δείχνει το URL του `.xml`.
3. Ιδιωτικό, τίποτα παλιό: `Only those you give this URL to can read the feed.` και κουμπί **Change the private URL**.
4. Το όνομα το ορίζει φίλτρο: κείμενο για το φίλτρο, κανένα κουμπί.
5. Αλλιώς: `Anyone who guesses this URL can read the feed. You can turn on a private URL below.`

Αν ένα κουμπί πατηθεί όταν δεν ισχύει, ή τρέχει δημιουργία, η σελίδα δείχνει `not_allowed` ή `busy` (βλ. πίνακα). Η ενότητα **Feed URL** (το checkbox) εμφανίζεται μόνο όσο το ιδιωτικό URL είναι κλειστό.

### Ο φάκελος `dc-export-feeds/` και τα αρχεία του (ιδιωτικό URL)

| Αρχείο | Τι είναι |
|---|---|
| `skroutz-<16 hex>.xml`, `skroutz-<16 hex>.xml.zip` | Το ιδιωτικό feed (και `bestprice-<16 hex>.xml` για τον τύπο `bestprice`, με το ίδιο τυχαίο κομμάτι). |
| `skroutz.xml`, `skroutz.xml.zip` | Παλιό URL που μένει ενώ υπάρχει ιδιωτικό (μέχρι το "Remove the old URL"). Ανανεώνεται σε κάθε δημιουργία. |
| `index.php` (`<?php // Silence is golden.`) | Γράφεται σε κάθε κατάστημα (και στα παλιά), στην πρώτη δημιουργία ή στην ενεργοποίηση του ιδιωτικού URL. Ο server δεν δείχνει πια τη λίστα του φακέλου (και τα τυχαία όνοματα των άλλων DC feed plugins). Δεν ξαναγράφεται αν υπάρχει. |
| `<όνομα>.xml.<8 χαρ.>.tmp` (και του zip, και `….tmp.<επίθημα>` της libzip) | Προσωρινά, για λίγα δευτερόλεπτα κατά τη δημιουργία. Αν η δημιουργία σκοτωθεί, μένουν και σβήνονται στην επόμενη δημιουργία του ίδιου τύπου αφού περάσουν 600 s. Δεν σβήνεται ποτέ άλλο αρχείο (π.χ. του `dc-feed-google-meta`). |

Το **Remove the old URL** σβήνει μόνο `skroutz.xml` και `skroutz.xml.zip` (ανά τύπο feed που έχει ιδιωτικό αρχείο), ποτέ το ιδιωτικό, το `index.php` ή αρχείο άλλου πρόσθετου.

### Hard links και hosting χωρίς hard links

- Όταν ο πελάτης ενεργοποιεί το ιδιωτικό URL, το `skroutz.xml` (και το zip) παίρνει και το νέο όνομα ως **hard link**: ένα αρχείο με δύο όνοματα, χωρίς αντιγραφή bytes. Το νέο URL δουλεύει αμέσως. Σε κάθε δημιουργία, το πρόσθετο γράφει νέο προσωρινό αρχείο και το μετονομάζει πάνω από κάθε όνομα, οπότε το παλιό και το νέο ονόμα δείχνουν στα ίδια δεδομένα. Δεν χρειάζεται διπλός χώρος.
- Αν ο host δεν δίνει hard links (η συνάρτηση `link` είναι απενεργοποιημένη στο `disable_functions`, ή το filesystem δεν τα υποστηρίζει): η ενεργοποίηση δεν κάνει τίποτα αμέσως, **το ιδιωτικό URL δουλεύει μετά την επόμενη δημιουργία** (η σελίδα λέει `The file at this URL is created at the next generation (Update XML feed above).`, το check `feed_url` δείχνει `attention`) και το Skroutz συνεχίζει να διαβάζει το παλιό URL. Η δημιουργία **αντιγράφει** το αρχείο στο παλιό όνομα: διπλός χώρος στον δίσκο και λίγα δευτερόλεπτα παραπάνω ανά δημιουργία (περίπου 3 έως 17 s για καταλόγους γύρω στις 290.000 εγγραφές) όσο μένει το παλιό URL. Αν γεμίσει ο δίσκος, η δημιουργία αποτυγχάνει (το ιδιωτικό αρχείο είναι ήδη νέο, το παλιό μια δημιουργία πίσω).
- Ανάμεσα στην ενεργοποίηση και στην επόμενη δημιουργία, το `get-status`, το `get-last-errors` και ο έλεγχος υγείας διαβάζουν το παλιό `skroutz.xml` όταν λείπει το ιδιωτικό αρχείο, και δεν αναφέρουν ότι λείπει το feed.
- Έλεγχος: `get-status` → `details.feed_file_name.old_file_linked`: `true` hard link, `false` ξεχωριστό αντίγραφο (host χωρίς hard links), `null` δεν υπάρχει παλιό URL. Λύση: ο πελάτης αλλάζει το URL στα marketplaces και πατά **Remove the old URL**, οπότε σταματά το κόστος.

### Το φίλτρο του όνοματος (`dicha_skroutz_feed_custom_xml_filename`)

- Το φίλτρο καλείται όπως πριν. Αν επιστρέψει τον τύπο του feed αμετάβλητο (π.χ. `skroutz`), προστίθεται το τυχαίο κομμάτι. **Κάθε άλλο όνομα χρησιμοποιείται όπως είναι, χωρίς τυχαίο κομμάτι.**
- Τότε η σελίδα δείχνει στη θέση του checkbox: `A developer filter (dicha_skroutz_feed_custom_xml_filename) sets the file name: no random part is added.`, και το `get-status` δείχνει check `feed_url` `off` με `details.feed_file_name.set_by_filter` true.
- Αν ήδη υπάρχει ιδιωτικό όνομα και το φίλτρο το αλλάξει, το `private` γίνεται false. Η αλλαγή του φίλτρου είναι δουλειά developer.

## Μηνύματα, σφάλματα και logs αυτολεξεί

### Ειδοποιήσεις στη σελίδα ρυθμίσεων

| Μήνυμα | Πότε | Σημασία |
|---|---|---|
| `Settings saved.` | Μετά το Save Changes (μήνυμα του WordPress μέσω `settings_errors()`, μία φορά) | Επιτυχία |
| `Nothing was saved: the form has more fields than the server accepts in one request (max_input_vars is <n>). Ask your host to raise max_input_vars, or select fewer categories and tags.` | Save Changes με κομμένο POST (settings error code `dicha_skroutz_feed_form_truncated`, τύπος error) | Δεν αποθηκεύτηκε τίποτα. Βλ. τα συμπτώματα |
| `XML feed was generated successfully!` + σύνδεσμος `View XML` | `feed_success=1` | Επιτυχία. Τα τρία μηνύματα αυτού του πίνακα για το feed εμφανίζονται μόνο αν το URL έχει και το έγκυρο `dicha_skroutz_feed_notice` (nonce του action `dicha_skroutz_feed_feed_result`): ένα `feed_success=1` γραμμένο με το χέρι δεν δείχνει τίποτα |
| `A feed generation is already running. Please try again in a few minutes.` | `feed_success=2` (notice-warning) | Τρέχει ήδη δημιουργία του ίδιου τύπου feed |
| `XML feed generation failed. Enable and then check plugin logs for more details.` | `feed_success=0` (notice-error) | Αποτυχία, δες logs |
| `You are not allowed to generate the XML feed.` | HTTP 403 | Ο χρήστης δεν έχει `manage_options` |
| `You are not allowed to change the feed URL.` | HTTP 403 των δύο κουμπιών του ιδιωτικού URL | Ο χρήστης δεν έχει `manage_options` |
| `The file at this URL is created at the next generation (Update XML feed above).` | Κάτω από το URL: ιδιωτικό, χωρίς φίλτρο, δεν υπάρχει το ιδιωτικό αρχείο | Κανένα κουμπί. Update XML feed. |
| `The feed is also written to the old URL, which anyone can guess. Change the feed URL at Skroutz, at BestPrice and at every other marketplace that reads this feed to the URL above; when all of them read it, remove the old URL.` | Warning με λίστα των παλιών URL και κουμπί **Remove the old URL** | Βλ. "Ιδιωτικό URL του feed" |
| `Only those you give this URL to can read the feed.` | Ιδιωτικό, τίποτα παλιό. Κουμπί **Change the private URL** | Όλα εντάξει |
| `Anyone who guesses this URL can read the feed. You can turn on a private URL below.` | Το όνομα είναι το παλιό | Ο πελάτης μπορεί να ενεργοποιήσει το ιδιωτικό URL |
| `A developer filter (dicha_skroutz_feed_custom_xml_filename) sets the file name: no random part is added.` | Φίλτρο ορίζει το όνομα (στη θέση του checkbox και στο box) | Βλ. "Το φίλτρο του ονόματος" |
| `The old URL is removed.` | Αποτέλεσμα `removed` (success) | Επιτυχία |
| `The old URL could not be removed completely. Check the permissions of the feed folder and try again.` | `remove_failed` (error) | Έμεινε αρχείο. Δικαιώματα φακέλου |
| `The private URL is changed. Give the new URL to Skroutz, BestPrice and every other marketplace that reads this feed.` | `changed` (success) | Ο πελάτης δίνει το νέο URL παντού |
| `The private URL is changed, but some feed files could not be renamed. They work after the next generation (Update XML feed above).` | `changed_partly` (warning) | Update XML feed. Κάποια αρχεία του προηγούμενου κλειδιού που δεν μετονομάστηκαν σβήστηκαν |
| `The private URL could not be changed: no random part could be made. Try again.` | `change_failed` (error): το `random_bytes()` απέτυχε, τίποτα δεν άλλαξε | Ξαναπροσπάθεια, αλλιώς developer |
| `A feed generation is running. Try again in a few minutes.` | `busy` (warning) | Τρέχει δημιουργία (lock). Βλ. το πρώτο σύμπτωμα |
| `This is not possible now. Reload the page to see what it offers.` | `not_allowed` (error): Remove χωρίς παλιό URL ή χωρίς ιδιωτικό αρχείο, Change όταν δεν είναι ιδιωτικό, με φίλτρο ή με παλιό URL | Reload |

Τα αποτελέσματα των δύο κουμπιών φαίνονται μόνο αν το URL έχει `dicha_skroutz_feed_file_result=<κωδικός>` και το έγκυρο `dicha_skroutz_feed_file_notice` (nonce του action `dicha_skroutz_feed_file_result`). Και τα δύο αφαιρούνται από τη γραμμή διευθύνσεων.

### WP-CLI

Εντολή: `wp dicha-skroutz-xml generate --type=skroutz`.

- Επιτυχία: `XML file generated successfully for '<type>'.`
- Lock (error): `A feed generation is already running. Please try again in a few minutes.`
- Άλλη αποτυχία (error): `Failed to generate XML file.`

### Server cron script

`includes/dicha-skroutz-feed-create-cron.php` (προαιρετικό `--type=<type>`).

- Επιτυχία: `XML file generated successfully for '<type>'.`
- Lock: `A feed generation is already running. Please try again in a few minutes.` και exit code 1.
- `Error: Could not locate wp-load.php. Ensure the WordPress root folder is accessible.`
- `Nice try, but this script can only be run from the command line.`

### Logs (WooCommerce → Status → Logs)

Το Log level (`dicha_skroutz_feed_log_level`): `disabled` = δεν γράφεται τίποτα, `minimal` (προεπιλογή, Basic logging) = πληροφορίες δημιουργίας, όλες οι δημιουργίες της ημέρας σε ένα αρχείο με source `xml-feed-for-skroutz-for-woocommerce`, `full` (Full logging) = και τα προϊόντα με σφάλματα, ένα αρχείο ανά δημιουργία με source `xml-feed-for-skroutz-for-woocommerce-<HHMM>` (ώρα έναρξης).

| Source | Επίπεδο | Μήνυμα |
|---|---|---|
| `xml-feed-for-skroutz-for-woocommerce` | warning | `XML generation skipped for feed type <type>: another generation is already running.` |
| `xml-feed-for-skroutz-for-woocommerce` (Basic logging) ή `xml-feed-for-skroutz-for-woocommerce-<HHMM>` (Full logging) | critical | `XML file generation failed. Errors: <λίστα>` |
| ίδιο | info | `XML generation started for feed type: <type>` |
| ίδιο | info | `XML creation start time: <d-m-Y H:i:s>` |
| ίδιο | info | `XML generation duration: <m> minutes and <s> seconds` |
| ίδιο | info | `Full script execution duration: <m> minutes and <s> seconds` |
| ίδιο | info | `Peak memory usage: <n> MB` |
| ίδιο | info | `Max memory limit: <n> MB` |
| ίδιο (μόνο full) | notice | `Product nodes with errors:` και η λίστα |
| `xml-feed-for-skroutz-for-woocommerce-generation-alert` | alert | `Possible error in Skroutz XML generation process. Last time generated: <time>` |
| ίδιο | info | `The Skroutz XML file generation was successful and is back on schedule. Last time generated: <time>` |

Γραμμές του critical `XML file generation failed. Errors: <λίστα>` που αφορούν τα αρχεία (spec 017). Η διαδρομή **περιέχει το τυχαίο κομμάτι του ιδιωτικού ονόματος**: μην την επικολλάς σε δημόσιο φόρουμ, ticket ή chat (το log το βλέπουν όσοι έχουν `manage_woocommerce`):

| Γραμμή (μέσα στη λίστα Errors) | Σημασία |
|---|---|
| `Could not create the file: <διαδρομή>` και `Could not create the file: <διαδρομή>.zip` | Δεν γράφτηκε το XML ή το zip στον φάκελο (δικαιώματα, γεμάτος δίσκος, hosting με FTP όπου αποτυγχάνουν και οι δύο τρόποι εγγραφής). Όταν το ιδιωτικό όνομα είναι ενεργό, το τυχαίο κομμάτι φαίνεται ως `[hidden]` (π.χ. `.../dc-export-feeds/skroutz-[hidden].xml`): το πραγματικό όνομα δεν μπαίνει σε logs, στατιστικά ή απαντήσεις βοηθού. |
| `Could not update the old feed file: <διαδρομή>.xml` (ή `.xml.zip`) | Δεν ανανεώθηκε το παλιό URL (`skroutz.xml`) από το νέο αρχείο. Η δημιουργία θεωρείται αποτυχημένη και το `last_run` δεν αλλάζει. Η διαδρομή είναι του παλιού ονόματος. |

Το `get-last-errors` και το `get-generation-stats` δείχνουν αυτές τις διαδρομές με `[hidden]` στη θέση του τυχαίου κομματιού.

Το alert source γράφεται όταν τρέχει ο έλεγχος του monitor και το Log level δεν είναι `disabled`. Email: θέμα `Alert about Skroutz XML generation at <site> (<D d-m-Y>)`, κείμενο ίδιο με τα δύο μηνύματα του alert source.

## Ποιος άλλαξε μια ρύθμιση (change log)

Κάθε αλλαγή των 31 options (29 ρυθμίσεων, μαζί με τα προαιρετικά πεδία και τα Specifications, και 2 πρόσβασης AI) καταγράφεται στην option `dicha_skroutz_feed_change_log` (χωρίς autoload), μόνο από την έκδοση που την έφερε και μετά. Δεν έχει οθόνη. Δεν γράφεται όταν η τιμή δεν αλλάζει (δύο φορές Save Changes χωρίς αλλαγή = καμία εγγραφή). Δεν επαναφέρει τιμές, μόνο ενημερώνει.

- Έλεγχος (WP-CLI): `wp option get dicha_skroutz_feed_change_log --format=json`. Πρώτη η πιο πρόσφατη εγγραφή. Κρατούνται οι τελευταίες **100** εγγραφές, οι παλαιότερες σβήνονται. Αν η option λείπει, δεν έχει γίνει αλλαγή από την ενημέρωση και μετά.
- Πεδία εγγραφής: `id`, `time` (Unix timestamp, UTC), `user_id` και `user_login` (ο χρήστης που έκανε την αλλαγή. `0` και κενό όταν δεν υπάρχει χρήστης, π.χ. WP-CLI ή cron), `via` (από πού), `option` (η option που άλλαξε), `changes` (λίστα) και `reason` (κενό, γεμίζει μόνο για AI ability).
- Τιμές του `via`: `admin` (σελίδα ρυθμίσεων ή άλλη οθόνη διαχείρισης), `cli` (WP-CLI), `cron` (προγραμματισμένη εργασία), `rest`, `ajax`, `ability` (AI assistant), `code` (άλλο πρόσθετο ή κώδικας).
- Κάθε στοιχείο του `changes` έχει `setting` (το id της ρύθμισης, π.χ. `log_level`, `cron_hours`, `cron_minute`, `monitor_email`) και `before` / `after`. Η αλλαγή του προγράμματος δίνει μία εγγραφή με δύο στοιχεία (`cron_hours`, `cron_minute`). Στην πρώτη αποθήκευση μιας option το `before` είναι `null`.
- Αντί για `before` / `after` μπορεί να υπάρχει `hidden`: `too_large` (τιμή πάνω από 1000 bytes, π.χ. λίστα με πολλές κατηγορίες: φαίνεται ότι άλλαξε, όχι το τι), `unregistered` (κλειδί που δεν γνωρίζει το πρόσθετο), `secret` (το τυχαίο κομμάτι του ονόματος του feed, `feed_file_key`: η αλλαγή φαίνεται, όχι η τιμή).
- Το log δείχνει ποιος, πότε και από πού, όχι αν η αλλαγή ήταν σωστή. Κρατά τις τιμές όπως είναι στη ρύθμιση, μαζί με το email του monitor και το `user_login`: μην το επικολλάς σε δημόσιο φόρουμ.
- Δεν καταγράφονται: `dicha_skroutz_feed_last_run`, `_last_alert_time`, `_generation_lock_*` (δεν είναι ρυθμίσεις) και τα meta προϊόντων (EAN, διαθεσιμότητα, Skroutz Price).
- Απεγκατάσταση: το log σβήνεται μαζί με τις υπόλοιπες options.
- Κλιμάκωση: αν μια αλλαγή που περιμένεις δεν φαίνεται, ή το `via` δεν ταιριάζει με όσα λέει ο πελάτης, developer.

## Ρυθμίσεις

Όλες στη σελίδα **Digital Challenge → Skroutz/BestPrice XML**. Αποθηκεύονται από το `options.php` και κάθε option έχει δικό της sanitizer. Αποθηκεύονται χωρίς autoload.

Autoload: το φίλτρο `wp_default_autoload_value` (WordPress 6.6+) δίνει `auto-off` στις 31 options όταν δημιουργούνται, από οποιοδήποτε αίτημα (και WP-CLI, cron, REST). Σε WordPress 6.0 έως 6.5 το φίλτρο δεν υπάρχει και μια option που δημιουργείται πρώτη φορά από τη φόρμα μπορεί να φορτώνεται αυτόματα (μικρές τιμές, χωρίς πρακτικό πρόβλημα). Όσες είναι ήδη αποθηκευμένες με `off`/`no` δεν αλλάζουν. Έλεγχος: `SELECT autoload FROM wp_options WHERE option_name = '<option>'`.

Οι sanitizers τρέχουν όταν αποθηκεύεις από τη φόρμα και όταν αλλάζει ρύθμιση το `update-setting` (το καλεί ρητά). Αλλαγή με `wp option update`, κώδικα ή REST γράφει την τιμή όπως δόθηκε, χωρίς έλεγχο. Οι τρεις αριθμητικές ρυθμίσεις (Global Price Increase, Fixed Shipping Cost, Free Shipping over) ελέγχονται πια και στον server: αρνητικό ή μη αριθμητικό (`abc`, `10%`) κρατά την αποθηκευμένη τιμή.

| Όνομα στην οθόνη | Option | Τιμές | Προεπιλογή | Αποτέλεσμα |
|---|---|---|---|---|
| WP Cron Schedule | `dicha_skroutz_feed_cron` | πίνακας `h` (κενό, 1, 2, 3, 4, 6, 8, 12, 24) και `m` (0-59) | `h` κενό, `m` 50 | Προγραμματίζει το `dicha_skroutz_feed_generation`. Κενό `h` = "No WP Cron". |
| Manufacturer | `dicha_skroutz_feed_manufacturer` | πίνακας slugs χαρακτηριστικών ή ταξινομιών μαρκών | κενό | Πηγή κατασκευαστή. Αν δεν υπάρχει τιμή, "OEM". |
| Color | `dicha_skroutz_feed_color` | πίνακας slugs | κενό | Πεδίο χρώματος |
| Sizes for Variations | `dicha_skroutz_feed_size` | πίνακας slugs | κενό | Ομαδοποίηση παραλλαγών μεγέθους |
| Default size if missing | `dicha_skroutz_feed_size_default_one_size` | `yes` ή κενό | `no` | Βάζει "One Size" όταν λείπει |
| Default Availability | `dicha_skroutz_feed_availability` | `1`, `2`, `2.5`, `3`, `3.5`, `4`, `5` | καμία αποθηκευμένη | Διαθεσιμότητα όταν το προϊόν δεν έχει δική του |
| Include products on backorder | `dicha_skroutz_feed_include_backorders` | `yes` ή κενό | `no` | Backorder μπαίνει στο feed |
| Attributes in Product name | `dicha_skroutz_feed_title_attributes` | πίνακας slugs | κενό | Προστίθενται στον τίτλο |
| Description to display | `dicha_skroutz_feed_description` | `short`, `long` | `short` | Ποια περιγραφή. Η άλλη είναι εφεδρική. |
| Global Price Increase (%) | `dicha_skroutz_feed_global_markup` | κενό ή αριθμός 0 ή μεγαλύτερος (`,` διαβάζεται ως `.`) | κενό | Αύξηση τιμών (όχι σε προϊόντα με Skroutz Price) |
| EAN/Barcode field | `dicha_skroutz_feed_enable_ean_field` | `yes` ή κενό | `no` σε WooCommerce 9.2+, αλλιώς `yes` | Προσθέτει δικό πεδίο EAN |
| Product categories filter, mode | `dicha_skroutz_feed_filter_categories`, `dicha_skroutz_incl_excl_mode_categories` | term IDs, mode `0` Exclude ή `1` Include | κενό | Φίλτρο κατηγοριών |
| Product tags filter, mode | `dicha_skroutz_feed_filter_tags`, `dicha_skroutz_incl_excl_mode_tags` | term IDs, mode `0` ή `1` | κενό | Φίλτρο ετικετών |
| Fixed Shipping Cost | `dicha_skroutz_feed_shipping_cost` | κενό ή αριθμός 0 ή μεγαλύτερος | κενό | Σταθερό κόστος αποστολής |
| Free Shipping over | `dicha_skroutz_feed_free_shipping` | κενό ή αριθμός 0 ή μεγαλύτερος | κενό | Όριο δωρεάν αποστολής |
| Season | `dicha_skroutz_feed_season` | αντικείμενο `source` (`""`, `attribute`, `meta`), `attribute`, `meta_key`, `text` (πάντα `""`) | `source` `""` | Πηγή του node `season` (έως 100 χαρακτήρες). Βλ. "Προαιρετικά πεδία προϊόντος" |
| Size Fit | `dicha_skroutz_feed_size_fit` | όπως το Season | `source` `""` | Node `size_fit` (έως 100) |
| Author | `dicha_skroutz_feed_author` | όπως το Season, έως 255 | `source` `""` | Node `author` (έως 255) |
| Country of Origin | `dicha_skroutz_feed_country_of_origin` | όπως το Season, και `source` `text` | `source` `""` | Node `country_of_origin` (έως 255). Το `text` (έως 255 χαρακτήρες) γράφεται για όλα τα προϊόντα όταν `source` `text`, αλλιώς για όσα δεν έχουν τιμή από την πηγή |
| Outlet | `dicha_skroutz_feed_outlet` | αντικείμενο `source` (`""`, `tag`, `meta`, `plugin_field`), `attribute` (πάντα `""`), `meta_key`, `text` (πάντα `""`), `tag` (term id ως ψηφία, `""` κανένα) | `source` `""` | Πηγή του node `outlet` (γράφεται μόνο `Y`) και του `outlet` μέσα σε `<variation>` μεγέθους. Βλ. "Outlet και Expiration Date (spec 014)" |
| Expiration Date | `dicha_skroutz_feed_expiration_date` | αντικείμενο `source` (`""`, `meta`, `plugin_field`), `attribute` (πάντα `""`), `meta_key`, `text` (πάντα `""`) | `source` `""` | Πηγή του node `expiration_date` (έως 255, CDATA), μόνο από το προϊόν ή το parent |
| Specifications | `dicha_skroutz_feed_specifications` | πίνακας από slugs χαρακτηριστικών όπως στο Products → Attributes, χωρίς `pa_`, έως 10 (τα πρώτα 10 κρατούνται, διπλά και μη scalar αφαιρούνται) | κενό / δεν υπάρχει | Τα χαρακτηριστικά που γράφονται ως `<spec name="<label>">` στο node `specifications`. Βλ. "Specifications (spec 016)". Στη φόρμα: γραμμή **Specifications**, ενότητα Optional product data |
| Log level | `dicha_skroutz_feed_log_level` | `disabled`, `minimal`, `full` | `minimal` | Βλ. Logs |
| Enable Generation Monitor | `dicha_skroutz_feed_monitor_enabled` | `yes` ή κενό | κλειστό | Ενεργοποιεί το ωριαίο `dicha_skroutz_feed_monitor` |
| Email Address to Notify | `dicha_skroutz_feed_monitor_email` | ένα email | κενό | Παραλήπτης alert |
| Use a private feed URL (ενότητα **Feed URL**, γραμμή "Private feed URL"; registry id `private_file_name`, label "Private feed URL") | `dicha_skroutz_feed_private_file_name` | `yes` ή κενό (κενό δεν γυρνά πίσω από φόρμα, ability ή κώδικα: μονόδρομο) | κενό (αλλά `yes` από την ενεργοποίηση σε νέα εγκατάσταση, βλ. spec 017) | Το όνομα του feed παίρνει τυχαίο κομμάτι, το παλιό URL μένει ενημερωμένο μέχρι το **Remove the old URL**. Ο πελάτης πρέπει να αλλάξει το URL σε Skroutz, BestPrice και κάθε marketplace. Η ενότητα φεύγει από τη σελίδα όταν είναι `yes`. `agent` true: ο βοηθός μπορεί να το ενεργοποιήσει μόνο με ρητό ναι. Αυτόματα γράφεται το `dicha_skroutz_feed_file_key` |
| Τυχαίο κομμάτι του ονόματος (registry id `feed_file_key`, label "Random part of the feed file name") | `dicha_skroutz_feed_file_key` | 16 lowercase hex (`^[0-9a-f]{16}$`), αλλιώς θεωρείται ότι λείπει | δεν υπάρχει | Secret: `list-settings` δείχνει `value` null και `secret` true, το `update-setting` το αρνείται (`dc_not_changeable`), το change log το κρύβει (`hidden` `secret`). Αλλάζει μόνο με το κουμπί **Change the private URL** (νέο κλειδί, μετονομασία των αρχείων) |
| AI assistant access (σελίδα Digital Challenge → AI assistant) | `dicha_skroutz_feed_agent_access` | `off`, `read`, `read_changes` | `off` | Επίπεδο πρόσβασης βοηθού AI. Δεν αλλάζει από ability. Δεν είναι στη σελίδα του πρόσθετου. |
| AI assistant access until | `dicha_skroutz_feed_agent_access_until` | Unix time ή `permanent` | κενό | Λήξη των αλλαγών (24 ώρες ή μόνιμα). Γράφεται μόνο από τη φόρμα της πρόσβασης. |

Εσωτερικές options (όχι από οθόνη): `dicha_skroutz_feed_last_run` (UTC timestamp τελευταίας επιτυχίας· τιμή που δεν είναι θετικός χρόνος, δηλαδή κενή, `0`, αρνητική ή το παλιό κείμενο της 1.0.x όπως `15/12/2024 10:00:00`, διαβάζεται παντού ως «ποτέ»: `null`), `dicha_skroutz_feed_last_alert_time`, `dicha_skroutz_feed_generation_lock_<feed_type>`.

Meta ανά προϊόν ή παραλλαγή: `dicha_skroutz_feed_custom_availability` (πεδίο "Skroutz Availability" στην καρτέλα "Export Feeds"), `dicha_skroutz_feed_ean_barcode` ("EAN/Barcode"), `dicha_skroutz_feed_price` ("Skroutz Price"). Spec 014: `dicha_skroutz_feed_is_outlet` ("Skroutz outlet": σε προϊόν `yes` ή απών, σε παραλλαγή `yes`, `no` ή απών) και `dicha_skroutz_feed_expiry_date` ("Expiration date", `YYYY-MM-DD`, μόνο σε simple και variable προϊόντα). Αντιγράφονται από το WPML.

Τιμές διαθεσιμότητας: `1` Available, `2` Available from 1 to 3 days, `2.5` Available from 4 to 6 days, `3` Available from 4 to 10 days (Deprecated), `3.5` Available up to 12 days, `4` Available up to 30 days (Deprecated), `5` Hide from XML. Στο XML γράφονται τα ελληνικά κείμενα του Skroutz.

## Όρια και γνωστή συμπεριφορά

- Μία δημιουργία ανά τύπο feed τη φορά (lock ανά τύπο). Οι τύποι `skroutz` και `bestprice` μπορούν να τρέχουν παράλληλα. Το lock λήγει μετά από 30 λεπτά.
- Το feed γράφεται ατομικά (προσωρινό αρχείο και μετονομασία): το Skroutz ή το BestPrice δεν κατεβάζουν ποτέ μισό αρχείο. Το zip δημιουργείται όταν υπάρχει `ZipArchive` (φίλτρο `dicha_skroutz_feed_zip_xml` για απενεργοποίηση).
- Μόνο simple και variable προϊόντα, όχι εικονικά ή ψηφιακά, όχι password-protected.
- Το κατώφλι δωρεάν αποστολής (Free Shipping over) στη λειτουργία redirection του Skroutz δεν ελέγχθηκε ούτε άλλαξε στο spec 018 (λειτουργία πρακτικά ξεπερασμένη).
- Η ώρα του cron schedule υπολογίζεται σε UTC.
- Ο προγραμματισμός (`dicha_skroutz_feed_generation`, `dicha_skroutz_feed_monitor`) ακολουθεί τις options `dicha_skroutz_feed_cron` και `dicha_skroutz_feed_monitor_enabled` από όπου κι αν αλλάξουν (φόρμα, `wp option update`/`add`, κώδικας). Η αποθήκευση της φόρμας ξαναστήνει το cron action ακόμα κι αν η τιμή δεν άλλαξε (επαναφέρει ακυρωμένο action). Τιμή του `dicha_skroutz_feed_cron` που δεν είναι πίνακας με κλειδί `h` αφήνει τον προγραμματισμό όπως είναι. `wp option update dicha_skroutz_feed_monitor_enabled yes` προγραμματίζει το ωριαίο monitor, με κενή τιμή το αφαιρεί.
- Τα φίλτρα κατηγοριών και ετικετών τυπώνουν στη σελίδα όλους τους όρους (έως 20000 ανά ταξινομία, 2 queries). Όροι αποθηκευμένοι πάνω από το όριο εμφανίζονται επιπλέον ως επιλεγμένοι. Με χιλιάδες όρους η σελίδα ανοίγει αργά (η αναζήτηση AJAX εκκρεμεί, βλ. Follow-ups του spec 003).
- Το πρόσθετο κρατά τις 10 τελευταίες δημιουργίες feed (option `dicha_skroutz_feed_generation_stats`), κοινές για όλους τους τύπους. Δημιουργίες που κόπηκαν δεν καταγράφονται.
- Το WP Cron δεν είναι αξιόπιστο σε χαμηλή επισκεψιμότητα.
- Απεγκατάσταση: σβήνει όλες τις options του πρόσθετου (το change log, τα στατιστικά δημιουργιών και τις δύο options πρόσβασης AI), τα transients των abilities (`dicha_skroutz_feed_ab_tok_*`, `dicha_skroutz_feed_ab_rate_*`) και τα προγραμματισμένα actions. Δεν σβήνει meta προϊόντων (EAN, διαθεσιμότητα, Skroutz Price, Skroutz outlet, Expiration date) ούτε τα αρχεία feed στο `uploads/dc-export-feeds/`. Δεν υπάρχει ρύθμιση "Delete all data".
- Το feed έχει δημόσιο URL (το χρειάζεται το Skroutz). Το ιδιωτικό URL (spec 017) δεν είναι αυθεντικοποίηση: είναι τυχαίο όνομα (64 bit) και προστατεύει μόνο όσο το URL μένει μυστικό. Το Skroutz δεν κάνει authentication (προτιμά λίστες IP, που το πρόσθετο δεν στήνει). Άγνωστα: οι κανόνες του BestPrice για το URL και το όριο μήκους URL στο Skroutz/BestPrice.
- Ιδιωτικό URL, όρια: μονόδρομο από τη σελίδα. Δεν υπάρχει redirect από το παλιό URL (θα έδινε το νέο όνομα σε όποιον μαντέψει το παλιό). Τα `wp dicha-skroutz-xml generate` και το server-cron script δεν τυπώνουν URL. Αλλαγές του τυχαίου κομματιού μόνο από το κουμπί, και μόνο όταν δεν μένει παλιό URL. Τα κουμπιά αρνούνται όσο τρέχει δημιουργία (`busy`). Το πρόσθετο κοιτά έως 50 αρχεία (`glob`) του κοινού φακέλου. Ο φάκελος είναι κοινός με άλλα DC feed plugins: το πρόσθετο σβήνει μόνο τα δικά του αρχεία.
- Ο φάκελος παίρνει `index.php` σε όλα τα καταστήματα, και σε όσα μένουν στο `skroutz.xml`. Το ιδιωτικό όνομα ισχύει και για το `bestprice` (ένα τυχαίο κομμάτι ανά site, `bestprice-<16 hex>.xml`): η σελίδα δείχνει το URL του `skroutz`, που διαβάζουν και τα δύο.
- Δεν υπάρχει ελληνική μετάφραση στον κώδικα.

## Ικανότητες AI (AI abilities)

Pattern DCP-020. Οι ικανότητες είναι της WordPress Abilities API (WordPress 6.9+, χωρίς αυτήν δεν καταχωρίζεται τίποτα) και εκτίθενται μέσω REST (`wp-abilities/v1`) και MCP. Όνομα: `xml-feed-for-skroutz-for-woocommerce/<ability>`. Κατηγορία: `xml-feed-for-skroutz-for-woocommerce`. Spec: `docs/specs/005-ai-access-and-abilities.md`.

### Σύνδεση βοηθού AI (MCP)

Το πρόσθετο μόνο καταχωρίζει τις abilities. Ο βοηθός τις φτάνει μέσω του επίσημου πρόσθετου **MCP Adapter** (wordpress.org, απαιτεί WordPress 6.9+ και PHP 7.4+). Οι abilities είναι σημαδεμένες ως public για MCP (`meta.mcp.public`), οπότε τις δείχνει ο default server του, και εμφανίζονται μόνο όταν το επίπεδο είναι πάνω από `off`.

- Εγκατάσταση: Plugins → Add New → "MCP Adapter", ή `wp plugin install mcp-adapter --activate`.
- Endpoint του default server (HTTPS): `<Site Address>/wp-json/mcp/mcp-adapter-default-server`.
- Authentication: Application Passwords του WordPress (Users → Profile → Application Passwords), HTTP Basic. Ο adapter δεν έχει OAuth: web εφαρμογές chat (claude.ai, ChatGPT web) δεν συνδέονται απευθείας σήμερα. Desktop και CLI clients συνδέονται.
- Tools του default server: `mcp-adapter-discover-abilities`, `mcp-adapter-get-ability-info`, `mcp-adapter-execute-ability`.
- Ο χρήστης του Application Password πρέπει να είναι Administrator: κάθε ability του πρόσθετου θέλει και `manage_options`. Σύσταση: ξεχωριστός χρήστης administrator μόνο για τον βοηθό. Για να κοπεί η πρόσβαση: επίπεδο Off και ανάκληση του Application Password.
- Desktop clients (Claude Desktop: Settings → Developer → Edit Config. Cursor: `~/.cursor/mcp.json`) μέσω του helper `npx -y @automattic/mcp-wordpress-remote@latest` με env `WP_API_URL` (το endpoint), `WP_API_USERNAME`, `WP_API_PASSWORD` (το application password).
- Claude Code: `claude mcp add --transport http <όνομα> <endpoint> --header "Authorization: Basic <base64 του username:application password>"`.
- Τοπικά/WP-CLI (STDIO): `wp mcp-adapter serve --server=mcp-adapter-default-server --user=<login διαχειριστή>`.
- Το application password είναι διαπιστευτήριο: το δημιουργεί και το δίνει άνθρωπος, ο agent δεν το ζητά στη συζήτηση ούτε το γράφει σε tickets.

### Επίπεδα πρόσβασης

Option `dicha_skroutz_feed_agent_access` (χωρίς autoload), τιμές `off` (προεπιλογή), `read`, `read_changes`. Η option `dicha_skroutz_feed_agent_access_until` κρατά το τέλος του `read_changes`: Unix time ή `permanent`.

| Επίπεδο | Στην οθόνη | Τι επιτρέπει |
|---|---|---|
| `off` | Off | Δεν καταχωρίζεται καμία ability του πρόσθετου. |
| `read` | Read only | `get-status`, `get-last-errors`, `list-settings`, `list-setting-changes`, `explain-product`, `preview-product-entry`, `get-skroutz-feed-rules`, `find-products-missing-data`, `get-generation-stats`, `list-setting-values`. |
| `read_changes` | Read and change settings | Και τα `update-setting` και `update-product-fields`. Για 24 ώρες (For 24 hours) ή `permanent` (Permanently, με τσεκαρισμένη επιβεβαίωση). |

- Ποιος το ορίζει: μόνο άνθρωπος με `manage_options`, στο wp-admin, **Digital Challenge → AI assistant** (ελληνικά "Βοηθός AI"), ενότητα **Skroutz/BestPrice XML**. Η σελίδα είναι κοινή (`includes/shared/class-dc-ai-assistant.php`). Όταν υπάρχουν πολλά πρόσθετα Digital Challenge, τη σελίδα την έχει το αντίγραφο του πρώτου που φορτώνει, και φαίνεται όπως πριν. Όταν τη σελίδα την έχει το αντίγραφο αυτού του πρόσθετου, τα κείμενά της είναι αγγλικά (π.χ. σε ελληνικό wp-admin) μέχρι να υπάρξει μετάφραση στο translate.wordpress.org, γιατί το αντίγραφο φέρει πλέον το text domain του πρόσθετου και όχι δικά του αρχεία μετάφρασης: δεν είναι σφάλμα.
- Μετά τις 24 ώρες το επίπεδο γίνεται `read` μόνο του (ελέγχεται σε κάθε αίτημα, χωρίς scheduled job). Λείπων ή άκυρος χρόνος κλείνει τις αλλαγές. Το "Permanently" χωρίς τσεκαρισμένη επιβεβαίωση αποθηκεύεται ως 24 ώρες, με προειδοποίηση.
- Ενημερωμένα sites δεν έχουν την option και διαβάζονται ως `off`. Νέες ενεργοποιήσεις του πρόσθετου τη δημιουργούν με `off`.
- Οι abilities, το REST, το AJAX, το cron και το WP-CLI μπορούν μόνο να **κατεβάσουν** το επίπεδο. Προσπάθεια αύξησης εκτός της σελίδας αναιρείται και γράφεται προειδοποίηση στο WooCommerce → Status → Logs, source `xml-feed-for-skroutz-for-woocommerce` (ανεξάρτητα από το Log level). Δείγματα μηνυμάτων: `An AI assistant access level created outside the form was set back to off.` (`wp option add` με επίπεδο πάνω από `off`), `An AI assistant changes time created outside the form was removed.`, `A write of the AI assistant changes time was refused: only the form on Digital Challenge > AI assistant sets it.`
- Το φίλτρο `dicha_skroutz_feed/agent_access/level` (developer) μπορεί μόνο να χαμηλώσει το επίπεδο.
- Κάθε αλλαγή ρύθμισης, και των δύο options πρόσβασης, καταγράφεται στο change log και διαβάζεται με `list-setting-changes` (`via` = `ability` όταν την έκανε βοηθός, με το `reason`). **Εξαίρεση:** οι αλλαγές του `update-product-fields` (Outlet, Expiration Date) δεν είναι ρυθμίσεις και **δεν** μπαίνουν στο change log· το `list-setting-changes` δεν τις δείχνει. Η απάντηση του `update-product-fields` το λέει (βλ. παρακάτω).
- Όρια: 60 κλήσεις ανάγνωσης και 20 κλήσεις εγγραφής το λεπτό ανά χρήστη (σφάλμα `dc_rate_limited`). Τα preview tokens ισχύουν 10 λεπτά και χρησιμοποιούνται μία φορά.
- Δικαίωμα κάθε ability: `manage_options` (το `Dicha_Skroutz_Feed_Settings::CAPABILITY`). Το επίπεδο ελέγχεται ξανά κατά την εκτέλεση. Σε WordPress 7.2+ κάθε ability δηλώνει και `required_capabilities` = `[ "manage_options" ]`: το WordPress το ελέγχει πριν από τον δικό μας έλεγχο και ένας χρήστης χωρίς `manage_options` (π.χ. shop manager) δεν βλέπει τις abilities στις λίστες (`wp_get_abilities( [ 'has_required_capabilities' => true ] )`, REST `GET wp-abilities/v1/abilities`, MCP discover). Σε 6.9 έως 7.1 δεν υπάρχει το πεδίο και ισχύει μόνο ο έλεγχος κατά την εκτέλεση (ίδιο αποτέλεσμα: άρνηση).

### Οι πέντε κοινές abilities

| Ability | Επίπεδο | Τι κάνει | Preview |
|---|---|---|---|
| `get-status` | read | Πρώτη κλήση για κάθε ερώτηση: έκδοση, περιβάλλον, `health` (`ok`, `attention`, `error`), τα `checks`, το `agent_access` (επίπεδο και λήξη) και τα `details` του πρόσθετου. | Όχι |
| `get-last-errors` | read | Τα γνωστά προβλήματα, νεότερα πρώτα, ανά area. Είσοδος: `area`, `since` (ISO 8601, προεπιλογή 30 ημέρες· κενό `""` μετράει σαν να μην δόθηκε), `limit` (1 έως 50, προεπιλογή 20). Το `checked` λέει ποια areas διαβάστηκαν: σφάλμα που λείπει από area που δεν ελέγχθηκε δεν αποδεικνύει τίποτα. Emails και μακριά tokens κρύβονται. | Όχι |
| `list-settings` | read | Οι 31 ρυθμίσεις (29 του πρόσθετου και 2 της πρόσβασης AI): `id`, `label`, `description`, `type`, `value`, `secret`, `is_set`, `can_change`, και `choices` για τα enum. Είσοδος: `setting` (προαιρετικό). Στο επίπεδο `read` το `can_change` είναι παντού `false`. Δείχνει το email του monitor (δεν είναι μυστικό). | Όχι |
| `update-setting` | read_changes | Αλλάζει μία ρύθμιση, μόνο από τις 28 του πρόσθετου που το επιτρέπουν (όχι το `feed_file_key`). Είσοδος: `setting`, `value`, `reason` (1 έως 200 χαρακτήρες, γράφεται στο change log), `preview_token`. | Ναι |
| `list-setting-changes` | read | Το change log (νεότερες πρώτα, έως 50): ποιος, πότε, από πού (`via`), πριν και μετά, `reason`. Είσοδος: `setting`, `via`, `limit`. Το `kept` είναι το πλήθος που κρατιέται (έως 100). | Όχι |

**Έλεγχοι του `get-status`** (στη σειρά, με `id`, `label`, `state`, `message`, `where`). Τα μηνύματα είναι αγγλικά και αυτολεξεί:

| `id` | Κατάσταση | Μήνυμα | Σημασία και έλεγχος |
|---|---|---|---|
| `feed_file` | ok | `The feed file exists.` | Υπάρχει το XML στο `uploads/dc-export-feeds/`. |
| `feed_file` | error | `The feed was generated before, but its file is missing.` | Υπάρχει `dicha_skroutz_feed_last_run` με θετικό χρόνο αλλά λείπει το αρχείο: σβήστηκε. (Με `0`, αρνητική τιμή ή το παλιό κείμενο της 1.0.x το `last_run` διαβάζεται ως ποτέ και ο έλεγχος δίνει `attention` `The feed has never been generated.`.) Ανανέωση με "Update XML feed". |
| `feed_file` | attention | `The feed has never been generated.` | Καμία δημιουργία ακόμα. |
| `feed_fresh` | ok | `The feed was generated <age> ago.` | Μέσα στο όριο (προεπιλογή 4 ώρες, φίλτρο `dicha_skroutz_feed_max_hours_before_alert`). |
| `feed_fresh` | attention | `The feed was generated <age> ago, more than the <n> hours before an alert.` (και ` An alert was sent.` αν υπάρχει `dicha_skroutz_feed_last_alert_time`) | Το feed είναι παλιό. Δες `schedule`, `jobs_overdue`, `get-last-errors`. |
| `feed_fresh` | attention | `The feed has never been generated.` | |
| `feed_url` | off | `A developer filter sets the file name, so no random part is added.` | Το φίλτρο `dicha_skroutz_feed_custom_xml_filename` ορίζει το όνομα (`details.feed_file_name.set_by_filter` true). Τίποτα να κάνει ο πελάτης. Αν το θέλει ιδιωτικό, developer. |
| `feed_url` | off | `The feed URL has no random part and can be guessed. The person can turn on "Use a private feed URL" on the plugin's page.` | Παλιό όνομα. Πες στον πελάτη ότι μετά την ενεργοποίηση πρέπει να αλλάξει το URL σε Skroutz, BestPrice και κάθε marketplace. Ενεργοποίηση: ο πελάτης ή, με ρητό ναι, το `update-setting` `private_file_name` `"yes"`. |
| `feed_url` | error | `The private feed URL is on but has no random part, so the feed is written to the guessable name. The person must press "Change the private URL" on the plugin's page.` | Η option είναι `yes` αλλά λείπει ή δεν είναι έγκυρο (16 hex) το `dicha_skroutz_feed_file_key` (π.χ. σβήστηκε με το χέρι). Ο πελάτης πατά **Change the private URL** και δίνει το νέο URL παντού. Αν το κουμπί δεν εμφανίζεται (παλιό URL), developer. |
| `feed_url` | attention | `The private URL works after the next feed generation.` | Υπάρχει `skroutz.xml` αλλά όχι το ιδιωτικό αρχείο (νέα εγκατάσταση που δεν έχει δημιουργηθεί, ή host χωρίς hard links). Ο πελάτης πατά **Update XML feed**. Μέχρι τότε το marketplace διαβάζει το παλιό URL. |
| `feed_url` | attention | `The feed is also written to the old URL, which anyone can guess (skroutz.xml). Remove it once Skroutz, BestPrice and every other marketplace read the new URL.` (τα ονόματα χωρισμένα με κόμμα, π.χ. `bestprice.xml, skroutz.xml`) | Μένει παλιό URL. Πες στον πελάτη: πρώτα αλλάζει το URL παντού, μετά **Remove the old URL** (άνθρωπος, με το confirm). Ο βοηθός δεν το κάνει. |
| `feed_url` | attention | `The feed folder has no index.php yet; it is added at the next generation.` | Ο φάκελος δεν έχει `index.php`: ο server μπορεί να δείχνει τη λίστα των αρχείων. Λύση: **Update XML feed**. |
| `feed_url` | ok | `The feed has a private URL.` | Όλα εντάξει. |
| `schedule` | ok | `Every <h> hours at minute <m>.` | Υπάρχει pending ή in-progress `dicha_skroutz_feed_generation`. |
| `schedule` | error | `A schedule is saved but no generation is pending or running.` | Λείπει το action. Η αποθήκευση της σελίδας ρυθμίσεων ξαναστήνει το πρόγραμμα. |
| `schedule` | off | `No WP Cron: a server cron job or WP-CLI must generate the feed.` | Εσκεμμένο αν υπάρχει server cron. |
| `schedule` | attention | `Old format: a person saves the plugin's page once before an assistant changes the schedule.` | Η option `dicha_skroutz_feed_cron` είναι παλιό string (`hourly`, `twicedaily`, `daily`). Ο πελάτης αποθηκεύει μία φορά τη σελίδα ρυθμίσεων. |
| `jobs_overdue` | ok | `No job of the plugin is more than an hour late.` | |
| `jobs_overdue` | attention | `A job of the plugin is more than an hour late: WP-Cron or the Action Scheduler queue may not be running.` | Pending `dicha_skroutz_feed_generation` ή `dicha_skroutz_feed_monitor` (ομάδα `dicha_feeds_generation`) με καθυστέρηση πάνω από 1 ώρα. |
| `jobs_overdue` | attention | `Action Scheduler is not loaded.` | |
| `generation_running` | ok | `Not running.` ή `Running, last heartbeat at <ISO 8601>.` | Το lock `dicha_skroutz_feed_generation_lock_skroutz`. |
| `generation_running` | attention | `Stale lock, the next run takes it over.` | Το lock είναι παλιότερο από `STALE_AFTER` (600 s). Δεν ζητά ενέργεια. |
| `monitor` | ok | `The monitor is on and has an email address.` | |
| `monitor` | attention | `The monitor is on but has no valid email address to alert.` | Ο πελάτης βάζει email στο "Email Address to Notify". |
| `monitor` | off | `The monitor is off.` | |
| `log_level` | ok | `Problems are logged to WooCommerce → Status → Logs.` | |
| `log_level` | attention | `Problems are not logged.` | Log level "No logging". |
| `optional_fields` | off | `No optional field is used.` | Κανένα από τα Season, Size Fit, Author, Country of Origin, Outlet, Expiration Date δεν έχει πηγή και κανένα Specification δεν είναι επιλεγμένο. |
| `optional_fields` | ok (Specifications) | `In use: Specifications (<n> attribute)` / `Specifications (<n> attributes)` | Μέσα στη λίστα `In use: ...`, μετά τα πεδία. Π.χ. `In use: Season (the attribute yliko), Specifications (2 attributes).` |
| `optional_fields` | attention (Specifications) | `Specifications: the attribute <slug> does not exist.` / `Specifications: the attributes <slug>, <slug> do not exist.` | Επιλεγμένο slug που η ταξινομία του (`pa_<slug>`) δεν υπάρχει (`taxonomy_exists()`). Ονομάζονται έως 10, μετά `and <n> more`. Ο πελάτης βγάζει το slug από τη γραμμή **Specifications**. |
| `optional_fields` | ok | `In use: <πεδία>.` | Κάθε πεδίο που χρησιμοποιείται γράφεται ως `<Όνομα> (the attribute <slug>)`, `<Όνομα> (the custom field <key>)`, `<Όνομα> (a fixed text)`, `<Όνομα> (the product tag <id>)` ή `<Όνομα> (the field on the product page)`, χωρισμένα με κόμμα. Π.χ. `In use: Season (the attribute yliko), Outlet (the product tag 80).` |
| `optional_fields` | attention | `<Όνομα>: the attribute <slug> does not exist.` / `<Όνομα>: no attribute is chosen.` / `<Όνομα>: no custom field is named.` / `<Όνομα>: the fixed text is empty.` / `<Όνομα>: no tag is chosen.` / `<Όνομα>: the product tag <id> does not exist.` | Πεδίο με πηγή που δείχνει σε τίποτα (`taxonomy_exists( 'pa_<slug>' )` false, κενό slug, κενό `meta_key`, κενό `text`, κενό `tag`, ή `tag` που δεν είναι όρος `product_tag` (`get_term()`)). Περισσότερα προβλήματα: ένα μήνυμα ανά πεδίο, χωρισμένα με κενό. Η πηγή `plugin_field` (`the field on the product page`) δεν είναι ποτέ πρόβλημα. Το label του ελέγχου είναι `Optional Skroutz fields`, το `where` η σελίδα ρυθμίσεων. Ο πελάτης διορθώνει την πηγή στην ενότητα **Optional product data**. Ένα slug που είναι αποθηκευμένο με το πρόθεμα `pa_` (π.χ. μέσω `update-setting`) δεν αναφέρεται πια ως "does not exist" όταν το feed το διαβάζει (spec 020): ελέγχεται η ίδια ταξινομία που διαβάζει το feed. Ο έλεγχος δεν κοιτά αν τα προϊόντα έχουν τιμή. Παράδειγμα: `Outlet: the product tag 999999 does not exist.` |

Το `health` είναι το χειρότερο από τα states `ok`, `attention`, `error` (το `off` δεν μετρά).

Ο έλεγχος `feed_url` (label `Feed URL`, `where` η σελίδα του πρόσθετου) έρχεται μετά το `feed_fresh`. Οι καταστάσεις ελέγχονται με τη σειρά του πίνακα και ισχύει η πρώτη που ταιριάζει: φίλτρο, παλιό όνομα, χωρίς κλειδί, ιδιωτικό αρχείο που λείπει, παλιό URL που μένει, χωρίς `index.php`, ok. Το label και τα μηνύματα του ελέγχου είναι αγγλικά (δεν μεταφράζονται).

**Τι βλέπει ο βοηθός για το URL.** Το `details.feed_url` έχει το τυχαίο κομμάτι κρυμμένο: `https://<site>/wp-content/uploads/dc-export-feeds/skroutz-[hidden].xml` όσο το ιδιωτικό όνομα είναι σε χρήση, αλλιώς το πραγματικό URL (`.../skroutz.xml`). **Κανένα ability δεν επιστρέφει το τυχαίο κομμάτι** (16 lowercase hex). Ο βοηθός δεν το ξέρει, δεν το μαντεύει και δεν το ζητά: στέλνει τον πελάτη στη σελίδα του πρόσθετου (**XML Feed Tools**) για να το αντιγράψει. Το ίδιο `[hidden]` μπαίνει στα μηνύματα του `get-generation-stats` και του `get-last-errors` (π.χ. ένα `job_failed` με διαδρομή αρχείου). Το `redact()` του `get-last-errors` δεν το πιάνει (κρύβει μόνο tokens από 32 χαρακτήρες και πάνω), γι' αυτό μπαίνει ξεχωριστό κρύψιμο.

**`details.feed_file_name`:**

| Πεδίο | Τιμή |
|---|---|
| `private` | boolean: το τυχαίο κομμάτι είναι στο όνομα του `skroutz` |
| `set_by_filter` | boolean: το όνομα το ορίζει το φίλτρο `dicha_skroutz_feed_custom_xml_filename` |
| `private_file_ready` | boolean: υπάρχει το ιδιωτικό αρχείο (false και όταν δεν είναι ιδιωτικό) |
| `old_urls` | λίστα με πλήρη URL των παλιών αρχείων που μένουν (π.χ. `https://<site>/wp-content/uploads/dc-export-feeds/skroutz.xml`), `[]` αν δεν μένει κανένα |
| `old_file_linked` | `true`: το παλιό αρχείο είναι το ίδιο αρχείο με το ιδιωτικό (hard link). `false`: ξεχωριστό αντίγραφο (host χωρίς hard links: διπλός χώρος, το URL δουλεύει μετά την επόμενη δημιουργία). `null`: δεν μένει παλιό URL |
| `folder_protected` | boolean: υπάρχει το `index.php` στον φάκελο |

Τα `details` του `get-status` (ποτέ το email, ποτέ το τυχαίο κομμάτι): `feed_url`, `feed_file_name`, `feed_file_bytes`, `feed_modified`, `last_run` (`null` όταν δεν υπάρχει θετικός χρόνος: καμία δημιουργία ακόμα, `0`, αρνητική τιμή ή το παλιό κείμενο της 1.0.x), `schedule` (`hours`, `minute`), `next_generation`, `generation_running`, `monitor_enabled`, `max_hours_before_alert`, `last_alert`, `log_level`. Ώρες σε ISO 8601 UTC, ή `null`.

**Areas του `get-last-errors`:**

| Area | Code | Μήνυμα | Σημασία |
|---|---|---|---|
| `jobs` | `timed_out_by_scheduler` | `Action Scheduler marked the job failed after 300 s, but the feed was generated at <ISO 8601>.` ή `Action Scheduler marked the job failed after 300 s, but the generation is still running.` | Σχεδόν ψευδές σφάλμα: ο Action Scheduler μαρκάρει ως failed ένα action που τρέχει πάνω από 300 s, ενώ η δημιουργία (ένα μεγάλο action) μπορεί να συνεχίστηκε. Ισχύει για το νεότερο failed `dicha_skroutz_feed_generation` όταν το `last_run` είναι μετά την προγραμματισμένη ώρα του και μέχρι τόσες ώρες μετά όσες το πρόγραμμα (24 αν δεν υπάρχει), ή όταν τρέχει ακόμα δημιουργία (μη ληγμένο lock) που ξεκίνησε μετά την προγραμματισμένη ώρα. Δεν ζητά ενέργεια. Για μεγάλα καταστήματα προτείνεται "No WP Cron" με server cron. |
| `jobs` | `job_failed` | `Job <hook> failed: <τελευταίο μήνυμα του log, έως 200 χαρακτήρες>` (ή `Job <hook> failed.`). Το τυχαίο κομμάτι ενός ονόματος αρχείου μέσα στο μήνυμα γίνεται `[hidden]` πριν την κοπή | Πραγματική αποτυχία. Ένα στοιχείο ανά hook (`dicha_skroutz_feed_generation`, `dicha_skroutz_feed_monitor`) με `count` τα failed actions από το `since`. Το `where` είναι το Scheduled Actions φιλτραρισμένο στο hook. Η αιτία ψάχνεται στα logs του WooCommerce (source `xml-feed-for-skroutz-for-woocommerce` με Basic logging, `xml-feed-for-skroutz-for-woocommerce-<HHMM>` με Full logging). Το `timed_out_by_scheduler` ελέγχεται μόνο για το generation, το monitor δίνει πάντα `job_failed`. |
| `feed` | `feed_missing` | `The feed has been generated before (<ISO 8601>) but its file is missing.` | Λείπει το αρχείο. |
| `feed` | `feed_stale` | `The feed was last generated <age> ago, more than the <n> hours before an alert.` | Παλιό feed. |

Το `entity` είναι `{ type: job, id: <id του action> }` ή `{ type: feed, id: skroutz }`. Το area `jobs` υπάρχει μόνο όταν είναι φορτωμένος ο Action Scheduler. Διαβάζονται μόνο τα actions του πρόσθετου, όχι των άλλων feed plugins της ίδιας ομάδας. Οι γραμμές των logs του WooCommerce δεν περιλαμβάνονται (εκκρεμές follow-up).

### Κωδικοί σφάλματος των abilities

| Code | HTTP | Μήνυμα | Σημασία |
|---|---|---|---|
| `dc_agent_access_denied` | 403 | `The AI assistant access of Skroutz/BestPrice XML does not allow this. A person changes it in wp-admin, Digital Challenge > AI assistant.` | Χαμηλό επίπεδο πρόσβασης (π.χ. έληξαν οι 24 ώρες). Το αλλάζει άνθρωπος. |
| `dc_rate_limited` | 429 | `Too many calls this minute. Wait a minute and try again.` | Όριο κλήσεων. |
| `ability_invalid_input` | 400 | Μήνυμα του WordPress (π.χ. `... is not of type integer.`) | Το WordPress αρνήθηκε είσοδο που δεν ταιριάζει με το schema της ability, πριν τρέξει ο κώδικας του πρόσθετου. Δεν είναι κωδικός του πρόσθετου. Διόρθωση του τύπου ή των πεδίων της εισόδου. |
| `dc_invalid_input` | 400 | `Unknown setting id. See list-settings.` / `Unknown setting id: <id>. list-settings without input lists them all.` / `value is not a valid <type> for this setting. See list-settings.` / `since is not an ISO 8601 time.` / `area is not one of: jobs, feed.` | Λάθος είσοδος (άγνωστη ρύθμιση ή περιοχή, ώρα που δεν διαβάζεται, ή τιμή εκτός `choices`). |
| `dicha_skroutz_feed_unknown_setting` | 400 | `Unknown setting.` | Το `list-setting-values` ρωτήθηκε για ρύθμιση εκτός των έντεκα ρυθμίσεων (`filter_categories`, `filter_tags`, `manufacturer`, `color`, `size`, `title_attributes`, `season`, `size_fit`, `author`, `country_of_origin`, `outlet`). Το schema δέχεται μόνο αυτές, οπότε εμφανίζεται κυρίως σε κλήση από κώδικα. Ο agent ζητά τα ids από `list-settings`. |
| `dc_not_changeable` | 403 | `An assistant can not change this setting: a person changes it in wp-admin.` | Μόνο για τις `agent_access` και `agent_access_until`. |
| `dc_preview_invalid` | 409 | `The preview_token is not valid (used, expired, of another input or user, or the value changed since the preview). Ask for a new preview.` | Νέο preview. Το token δένεται με χρήστη, ability, είσοδο (η σειρά των κλειδιών δεν μετράει) και την αποθηκευμένη τιμή. Preview που ήταν ανοιχτό την ώρα της ενημέρωσης του πρόσθετου στην έκδοση του spec 008 μπορεί να απορριφθεί μία φορά: ο βοηθός ζητά νέο preview (ισχύει έως 10 λεπτά). |
| `dicha_skroutz_feed_invalid_items` | 400 | `Nothing was changed. <id>: <λόγος> ...` (στα `data.items` ένα στοιχείο `{ product_id, reason }` ανά προϊόν) | `update-product-fields`: τίποτα δεν αλλάζει όταν έστω ένα στοιχείο είναι άκυρο. Λόγοι αυτολεξεί: `The id is repeated.`, `Not found, or in the trash.`, `Not a simple product, variable product or variation.`, `You may not edit it.`, `It changes no field.`, `outlet is not yes, no or same.`, `"same" is for variations only.`, `Expiration Date is set on the parent product <id>.`, `expiration_date is neither "clear" nor a date YYYY-MM-DD.` |
| `dicha_skroutz_feed_nothing_to_change` | 422 | `Nothing would change: every value is the stored one.` | `update-product-fields`: κάθε τιμή είναι ήδη η αποθηκευμένη. Δεν γράφεται τίποτα. |
| `dc_value_rejected` | 422 | `The plugin has no sanitizer for this setting.` / `Nothing would change: it is the current value, or the plugin's checks did not accept it.` | Η τιμή είναι ίδια με την τρέχουσα ή απορρίφθηκε από τον έλεγχο της φόρμας (π.χ. `-5` ή `abc` στο `global_markup`, μη έγκυρο email). Η ρύθμιση δεν αλλάζει. |

### Πώς δίνεται η τιμή στο `update-setting`

Το `value` έχει τον τύπο που δείχνει το `list-settings`. Το `update-setting` δουλεύει σε δύο κλήσεις: πρώτα χωρίς `preview_token` (επιστρέφει `preview` με `before`, `after`, `effect` και `preview_token`, ισχύει 600 s), και μόνο αφού ο άνθρωπος πει ρητά ναι, ίδια κλήση με το token. Η τιμή περνά από τον ίδιο sanitizer με τη φόρμα, το πρόγραμμα ξαναστήνεται όπως στην αποθήκευση της σελίδας και η αλλαγή μπαίνει στο change log.

| Ρύθμιση (`id`) | Τύπος | Τιμή |
|---|---|---|
| `cron_hours` (WP Cron Schedule) | enum | ένα από `""` (No WP Cron), `"1"`, `"2"`, `"3"`, `"4"`, `"6"`, `"8"`, `"12"`, `"24"` |
| `cron_minute` | integer | JSON ακέραιος 0 έως 59 |
| `manufacturer`, `color`, `size`, `title_attributes` | list | JSON πίνακας από strings, η **ολόκληρη νέα λίστα** (αντικαθιστά την αποθηκευμένη, `[]` την αδειάζει): slugs χαρακτηριστικών όπως στο Products → Attributes, χωρίς `pa_` (για το `manufacturer` και κλειδιά ταξινομιών μαρκών όπως `pwb-brand` όπου τα προσφέρει η φόρμα) |
| `size_default_one_size`, `include_backorders`, `enable_ean_field`, `monitor_enabled` | enum | `"yes"` ή `""` |
| `availability` | enum | `"1"`, `"2"`, `"2.5"`, `"3"`, `"3.5"`, `"4"`, `"5"` |
| `description` | enum | `"short"` ή `"long"` |
| `global_markup` | string | JSON string με αριθμό 0 ή μεγαλύτερο, π.χ. `"12.5"` (το `"12,5"` διαβάζεται ως `"12.5"`) |
| `shipping_cost`, `free_shipping` | string | όπως το `global_markup`, π.χ. `"3.5"`, `"60"` |
| `categories_mode`, `tags_mode` | enum | `"0"` (Exclude) ή `"1"` (Include) |
| `filter_categories`, `filter_tags` | list | JSON πίνακας από term ids ως strings, π.χ. `["15"]`, η ολόκληρη νέα λίστα. Τα ids δεν ελέγχονται ότι υπάρχουν και το preview δείχνει ids, όχι ονόματα |
| `season`, `size_fit`, `author`, `country_of_origin` | object | JSON αντικείμενο με strings `{ "source", "attribute", "meta_key", "text" }` (βλ. "Προαιρετικά πεδία προϊόντος" παρακάτω). Στέλνεται **ολόκληρο** το αντικείμενο· κλειδιά που λείπουν γίνονται `""` |
| `log_level` | enum | `"disabled"`, `"minimal"`, `"full"` |
| `monitor_email` | string | JSON string με ένα email |

- Το `cron_hours` και το `cron_minute` είναι τα κλειδιά `h` και `m` της ίδιας option `dicha_skroutz_feed_cron`: η αλλαγή του ενός κρατά το άλλο. Προσοχή στο `cron_hours`: μεγάλα καταστήματα χρησιμοποιούν "No WP Cron" με server cron job, γιατί ένα πρόγραμμα τρέχει όλον τον κατάλογο σε μία εργασία παρασκηνίου. Ο βοηθός αλλάζει το πρόγραμμα μόνο μέσα στις επιλογές της φόρμας (το πολύ ωριαίο).
- Αν η option `dicha_skroutz_feed_cron` είναι ακόμα παλιό string, το `get-status` δείχνει `attention` στο `schedule`: ο πελάτης αποθηκεύει πρώτα μία φορά τη σελίδα.
- `monitor_enabled` `""` αφαιρεί το pending `dicha_skroutz_feed_monitor`, `"yes"` το ξαναπρογραμματίζει.
- Έλεγχος αριθμών: τα `global_markup`, `shipping_cost`, `free_shipping` δέχονται κενό ή αριθμό της μορφής `^\d+([.,]\d+)?$`. Αρνητικό, γράμματα, `10%`, `1e3` δίνουν `dc_value_rejected` και η τιμή μένει. Ισχύει πια και για τη φόρμα (πριν το έλεγχε μόνο το πεδίο του browser): αν πελάτης λέει ότι δεν αποθηκεύεται "10%" ή αρνητικό ποσό, είναι αναμενόμενο και μένει η προηγούμενη τιμή.

### Custom abilities: εξήγηση και προεπισκόπηση προϊόντος (spec 006)

Και οι δύο: επίπεδο `read`, μόνο ανάγνωση (`readonly`), δικαίωμα `manage_options`, χωρίς preview token. Είσοδος: `product_id` (ακέραιος, τουλάχιστον 1, τίποτα άλλο). Δέχονται απλό ή variable προϊόν ή παραλλαγή. Id άλλου τύπου post δίνει `dicha_skroutz_feed_product_not_found`. Δουλεύουν και για draft ή private προϊόντα.

**Υπολογίζονται τώρα, το αρχείο αλλάζει μόνο στην επόμενη δημιουργία.** Οι τιμές βγαίνουν από τον ίδιο κώδικα του feed, με τις τρέχουσες ρυθμίσεις και τα τρέχοντα δεδομένα του προϊόντος, για ένα προϊόν. Το αρχείο XML στο `uploads/dc-export-feeds/`, το `dicha_skroutz_feed_last_run` και το lock δεν αλλάζουν. Αν ο πελάτης αλλάξει κάτι και ρωτήσει "γιατί το Skroutz δείχνει την παλιά τιμή;", το `changed_since_last_generation` (true) και το `last_generation` το δείχνουν: το προϊόν άλλαξε μετά την τελευταία δημιουργία και το feed δεν έχει ακόμα τη νέα τιμή. Λύση: νέα δημιουργία (από άνθρωπο).

| Ability | Τι κάνει | Έξοδος (κύρια πεδία) |
|---|---|---|
| `explain-product` | Γιατί το προϊόν ή η παραλλαγή είναι ή δεν είναι στο feed, και γιατί έχει αυτή την τιμή και διαθεσιμότητα. | `product_id`, `parent_id`, `type`, `name`, `edit_url`, `in_feed`, `verdict` (`in_feed`, `not_in_feed`, `partly_in_feed`: μόνο για variable με entries και skipped μαζί), `reasons` (έως 30), `checks`, `price` (`source`, `skroutz_price`, `global_markup`, `shop_price`, `computed`, `feed_price`, `changed_by_filter`), `availability` (`source`, `value`, `text`, `hidden`, `valid`, `feed_availability`), `feed_quantity`, `changed_since_last_generation`, `last_generation`, `warnings`, `specifications` (αντικείμενο όνομα → τιμή ή `null`). |
| `preview-product-entry` | Πώς θα γραφτεί το προϊόν στο XML στην επόμενη δημιουργία, χωρίς δημιουργία. | `product_id`, `parent_id`, `type`, `name`, `in_query`, `in_feed`, `entries` (τα πεδία όπως τα γράφει το feed), `product_entries_count`, `skipped` (`id`, `name`, `errors` με `feed_code`, `code`, `message`), `truncated`, `feed_type` (`skroutz`), `computed_at`, `last_generation` (ISO 8601 UTC ή `null`), `warnings`. |

Για παραλλαγή, το `entries` έχει μόνο τον κόμβο της (ή τον κόμβο μεγέθους που την περιέχει στο `variations[]`). Η παραλλαγή λύνεται πάντα μαζί με τον γονέα της και το `edit_url` δείχνει τον γονέα.

Όρια εξόδου: έως 50 entries, 200 variations ανά entry, 50 skipped, 30 reasons, περιγραφή έως 1000 χαρακτήρες (τότε `description_truncated` true). Αν κόπηκε κάτι, `truncated` true. Τα κενά πεδία παραλείπονται και οι χαρακτήρες ελέγχου γίνονται κενά, όπως στο XML.

**Κωδικοί λόγων (`reasons[].code`)** με `feed_code`, `where` και `count` (πλήθος skipped items με αυτόν τον κωδικό, 1 όταν δεν προέρχεται από skipped). Το `where` είναι URL ή `null`:

- Προϊόν: `<site>/wp-admin/post.php?post=<id>&action=edit` (για παραλλαγή το id του γονέα).
- Ρυθμίσεις: `<site>/wp-admin/admin.php?page=xml-feed-for-skroutz-for-woocommerce`.
- `null`: φίλτρο σε κώδικα (developer). Το μήνυμα λέει ποιο.

| Κωδικός | `feed_code` | Πότε | `where` |
|---|---|---|---|
| `type_not_supported` | | Ούτε simple ούτε variable | Προϊόν |
| `not_published` | | Δεν είναι δημοσιευμένο | Προϊόν |
| `hidden_from_catalog` | | Ορατότητα καταλόγου όχι `visible` ή `catalog` | Προϊόν |
| `password_protected` | | Έχει κωδικό πρόσβασης | Προϊόν |
| `virtual`, `downloadable` | | Εικονικό, ψηφιακό | Προϊόν |
| `out_of_stock` | | Κατάσταση `outofstock` (ή άλλη εκτός instock/backorder) | Προϊόν |
| `backorder_excluded` | `10-2` | `onbackorder` ενώ το "Include products on backorder" είναι κλειστό | Ρυθμίσεις |
| `category_filter`, `tag_filter` | | Το φίλτρο κατηγοριών ή ετικετών το αφήνει έξω | Ρυθμίσεις |
| `excluded_by_query_filter` | | Το query το άφησε έξω ενώ περνούν όλοι οι έλεγχοι: φίλτρο `dicha_skroutz_feed_product_query_args` | `null` |
| `excluded_by_product_filter` | | Στο query, αλλά χωρίς entry και χωρίς σφάλμα: φίλτρο `dicha_skroutz_feed_exclude_product_from_xml` | `null` |
| `variation_out_of_stock` | `10-1` | Παραλλαγή εκτός αποθέματος | Προϊόν |
| `variation_excluded_by_filter` | `10-4` | Φίλτρο `dicha_skroutz_feed_exclude_variation_from_xml` | `null` |
| `invalid_availability` | `20` | Η διαθεσιμότητα δεν είναι από τη λίστα | Προϊόν, ή Ρυθμίσεις αν η τιμή είναι η προεπιλεγμένη |
| `availability_hidden` | `60` | Διαθεσιμότητα "Hide from XML" (`5`) | Προϊόν, ή Ρυθμίσεις αν είναι η προεπιλεγμένη |
| `price_not_positive` | `30` | Τιμή 0 ή κενή | Προϊόν |
| `no_image` | `40` | Χωρίς εικόνα | Προϊόν |
| `no_category` | `50` | Χωρίς κατηγορία | Προϊόν |
| `no_exportable_variations` | `80-1` | Όλες οι παραλλαγές έχουν "Any" μέγεθος ή χρώμα | Προϊόν |
| `all_size_variations_skipped` | `80-2` | Όλες οι παραλλαγές μεγέθους έχουν σφάλμα ή κρύβονται | Προϊόν |
| `variation_data_error` | `80-3` | Κρίσιμο σφάλμα στα δεδομένα παραλλαγών | Προϊόν |
| `variation_disabled` | | Η παραλλαγή δεν είναι δημοσιευμένη | Προϊόν |
| `variation_no_price` | | Η παραλλαγή δεν έχει τιμή | Προϊόν |
| `variation_any_size_or_color` | | Η παραλλαγή έχει "Any" (κενή τιμή ή `0`) σε μέγεθος ή χρώμα, με τον κανόνα του feed (spec 020): ισχύει για χαρακτηριστικά με ελληνικά slugs (το `detail` τα δείχνει με το slug των ρυθμίσεων, π.χ. `pa_μέγεθος`)· δεν ισχύει για προϊόν σε κατηγορία χωρίς παραλλαγές μεγέθους ούτε όταν ένα φίλτρο έχει αλλάξει τα χαρακτηριστικά μεγέθους του προϊόντος | Προϊόν |
| `variation_not_located` | | Ο γονέας είναι στο feed, αλλά κανένας κόμβος δεν περιέχει την παραλλαγή και κανένας έλεγχος δεν αποτυγχάνει: developer | Προϊόν |
| `node_error` | (του feed) | Άγνωστος κωδικός σφάλματος του feed (μόνο στο `skipped`): το μήνυμα είναι του feed | |

Τα μηνύματα και τα `fix` των λόγων είναι αγγλικά, ελεύθερο κείμενο (δεν είναι σταθερά). Οι κωδικοί, το `feed_code`, το `where` και το `count` είναι σταθερά. Στην τιμή, το `changed_by_filter` true σημαίνει ότι φίλτρο ή πρόσθετο τιμολόγησης άλλαξε την τιμή που θα υπολογίζαμε (`computed` διαφορετικό από `feed_price`). Για variable προϊόν που ρωτήθηκε ως προϊόν, το `feed_price` είναι null και το `changed_by_filter` false (η τιμή είναι ανά παραλλαγή): δες την τιμή στην παραλλαγή.

**Τιμές όπως τις γράφει το feed (spec 024).** Οι τιμές κειμένου στα `preview-product-entry` (οι κόμβοι του entry), `explain-product` και στις προειδοποιήσεις τους (`warnings`, με τα μήκη των `max_length`) βγαίνουν με τον ίδιο κανόνα που τις γράφει το αρχείο: καθαρίζονται από χαρακτήρες που το XML δεν επιτρέπει και τα entities (`&amp;`) αποκωδικοποιούνται μία φορά, εκτός από την περιγραφή. Ένα όνομα "Tom & Jerry" φαίνεται λοιπόν `Tom & Jerry`, όχι `Tom &amp; Jerry`. Το μήκος που μετρά ο κανόνας `max_length` είναι του αποκωδικοποιημένου κειμένου (π.χ. κατηγορία με `&amp;` μετρά ένα χαρακτήρα για το `&`). Τα `specifications` (ονόματα και τιμές) μόνο καθαρίζονται, όπως τα γράφει το feed. Η τιμή του `explain-product` υπολογίζεται με τους ίδιους κανόνες τιμολόγησης που βλέπει το feed, και για τους δυναμικούς κανόνες τιμών του RightPress (Dynamic Pricing & Discounts), όπως η δημιουργία του feed. Αν η απάντηση ακόμα διαφέρει από το αρχείο, το αρχείο είναι παλιό (`changed_since_last_generation`) ή υπάρχει φίλτρο του πελάτη: developer.

**Σφάλματα της κλήσης** (δεν είναι λόγοι):

| Code | HTTP | Πότε | Τι λέει η υποστήριξη |
|---|---|---|---|
| `dicha_skroutz_feed_product_not_found` | 404 | `No product or variation has this id.` Το id δεν είναι προϊόν, ή είναι παραλλαγή χωρίς γονέα. | Έλεγξε το id (η παραλλαγή έχει δικό της id) και ότι είναι προϊόν WooCommerce. |
| `dicha_skroutz_feed_product_too_large` | 422 | `The product has more than 1000 variations. Explain and preview are not available for it.` | Το explain/preview δεν είναι διαθέσιμο για προϊόν με πάνω από 1000 παραλλαγές (ούτε ρωτώντας για μία από τις παραλλαγές του, γιατί λύνεται στο γονικό). Το όριο είναι 1000 παραλλαγές (`MAX_VARIATIONS`) και προστατεύει από timeout. Αν χρειάζεται όλο το προϊόν, developer. |
| `dicha_skroutz_feed_preview_unavailable` | 503 | Το site έχει εξωτερική (persistent) object cache που δεν μπορεί να αδειάσει μόνο την cache του αιτήματος: WordPress πριν το 6.1 ή παλιό drop-in Redis/Memcached. Η προεπισκόπηση δεν τρέχει (κανένα query), για να μην αδειάσει όλη η cache. | Ενημέρωση του WordPress (6.1+) ή του drop-in, από τον πελάτη ή το hosting. Μέχρι τότε ακολούθησε τη λίστα "Προϊόν λείπει από το feed". Δεν διορθώνεται από ρύθμιση. |
| `dicha_skroutz_feed_preview_query_widened` | 500 | Το query προϊόντων του feed επέστρεψε και προϊόν που δεν ζητήθηκε: φίλτρο τρίτου (π.χ. `pre_get_posts`) αγνόησε το `include`. Μήνυμα αυτολεξεί: `A plugin or theme filter makes the feed query return products that were not asked for, so the preview was not built.` Δεν χτίστηκε τίποτα. Ισχύει και για το `find-products-missing-data`. | Αναπαράγεται σε κάθε κλήση. Έλεγχος: ποιο πρόσθετο ή θέμα έχει `pre_get_posts` ή φίλτρο στο `dicha_skroutz_feed_product_query_args`. Λύση: developer (ο κώδικας του πελάτη πρέπει να σεβαστεί το `include`). Κανένα βήμα υποστήριξης δεν το διορθώνει. |

Ισχύουν και τα κοινά σφάλματα (`dc_agent_access_denied`, `dc_rate_limited`). Κάθε κλήση εκτελεί τα φίλτρα `dicha_skroutz_feed_*` όπως η δημιουργία: αν ο πελάτης έχει δικό του κώδικα εκεί, τρέχει και στην κλήση.

### Προειδοποιήσεις κανόνων Skroutz και `get-skroutz-feed-rules` (spec 007)

Spec: `docs/specs/007-skroutz-feed-rules.md`. Το αρχείο κανόνων που στέλνει το πρόσθετο (ένα μόνο αντίγραφο, δεν αντιγράφεται εδώ): [`includes/reference/skroutz-feed-rules.md`](../includes/reference/skroutz-feed-rules.md). Ο πίνακας πεδίων του Skroutz είναι η πηγή· το XSD αγνοείται. Η επικεφαλίδα του αρχείου γράφει την ημερομηνία ανάγνωσης και τις δύο πηγές.

**Σειρά για τον agent:** `explain-product` (verdict και `reasons`: αν είναι στο feed) → `warnings` (τιμές που σπάνε αντικειμενικό κανόνα, με rule id και section) → `get-skroutz-feed-rules` με `sections` για όσα δεν ελέγχει η PHP (σύνθεση ονόματος, κατηγορία, πραγματικός κατασκευαστής, χρώμα σε σχέση με την εικόνα, ποιότητα περιγραφής). Αυτά ο agent τα κρίνει μόνος του και τα λέει ως γνώμη.

**`warnings`** (στα `explain-product` και `preview-product-entry`, πίνακας, `[]` όταν δεν χτίζεται entry). Κάθε στοιχείο είναι ομάδα: `rule`, `section`, `field`, `message` (ελεύθερο αγγλικό κείμενο), `value` (η πρώτη τιμή έως 100 χαρακτήρες, ή το μήκος, ή `<w>x<h>`, ή ο αριθμός, ή null στο `required`), `count`, `ids` (έως 10). Σημαντικά:

- Οι προειδοποιήσεις **δεν** αλλάζουν το `verdict`, το `in_feed` ούτε τα `reasons`. Προϊόν εκτός feed δεν έχει προειδοποιήσεις: διόρθωσε πρώτα τα `reasons`, μετά εμφανίζονται.
- Για παραλλαγή, μόνο οι προειδοποιήσεις του δικού της item (`variations.*`) και του κόμβου.
- Δεν υπάρχει προειδοποίηση για percent-encoded σύνδεσμο
- Από το spec 018: σε προϊόν με χρώμα × μέγεθος, το `price_with_vat` κάθε χρώματος είναι η χαμηλότερη τιμή των δικών του μεγεθών (όχι ολόκληρου του προϊόντος). Οι σύνδεσμοι των ομάδων σε χαρακτηριστικά με ελληνικά slugs χρησιμοποιούν πια το κωδικοποιημένο κλειδί του χαρακτηριστικού, ώστε η σελίδα του προϊόντος να προεπιλέγει τον όρο. Αν πελάτης ρωτά γιατί άλλαξε η τιμή ενός χρώματος μετά την ενημέρωση, αυτό είναι το αναμενόμενο. (ελληνικά slugs), για τον έλεγχο GS1 του EAN, ούτε για διπλά id σε όλο το feed.
- Το μήκος μετριέται σε χαρακτήρες, όχι bytes. Εικόνα 1000×1000 περνά. Quantity `10000000` είναι έγκυρο.
- Οι παλιές διαθεσιμότητες `Διαθέσιμο από 4 έως 10 ημέρες` και `Διαθέσιμο από 10 έως 30 ημέρες` μένουν στο πρόσθετο, αλλά δίνουν `availability.allowed_value`.

**Rule ids** (`<section>.<έλεγχος>`, σταθερά, το section υπάρχει στο αρχείο κανόνων). Έλεγχοι: `required` (κενό υποχρεωτικό πεδίο), `max_length`, `https` (σύνδεσμος ή εικόνα χωρίς `https://`), `digits` (EAN όχι μόνο ψηφία), `format` (`price_with_vat`, `shipping_costs`), `range` (`vat` εκτός 0 ή 1 έως 100, `quantity` όχι ακέραιος ή πάνω από 10000000), `allowed_value` (διαθεσιμότητα εκτός των τεσσάρων τρεχουσών), `avif`, `min_size` (μεγάλη πλευρά κάτω από 1000 px, μόνο όταν το μέγεθος είναι γνωστό), `max_count` (πάνω από 15 μοναδικές εικόνες), `general.html`. Παραδείγματα: `ean.digits`, `mpn.required`, `name.max_length`, `product_link.https`, `image_link.min_size`, `variation_size.required`, `season.max_length`, `size_fit.max_length`, `author.max_length`, `country_of_origin.max_length`. Η πλήρης λίστα είναι οι γραμμές `Plugin checks:` του αρχείου κανόνων.

**`get-skroutz-feed-rules`:** επίπεδο `read`, `readonly`, δικαίωμα `manage_options`, χωρίς preview. Διαβάζει το αρχείο: δεν γράφει τίποτα, δεν κάνει HTTP.

| | |
|---|---|
| Είσοδος | `sections` (προαιρετικό, πίνακας από strings `^[a-z0-9_]+$`, έως 40 χαρακτήρες το καθένα, έως 50, μοναδικά). Χωρίς είσοδο: όλα τα sections (33). |
| Έξοδος | `header`, `sections` (`id`, `title`, `text`, με τη σειρά του αρχείου), `available_sections` (`id`, `title`), `unknown_sections` (ids που δεν βρέθηκαν). |
| Σφάλμα | `dicha_skroutz_feed_rules_unavailable` (500), μήνυμα `The Skroutz rules file is missing or empty.`: το αρχείο λείπει ή είναι κενό (π.χ. ελλιπής εγκατάσταση). Λύση: επανεγκατάσταση του πρόσθετου από wordpress.org· αν επιμένει, developer. |

Παράδειγμα: το `explain-product` δίνει `ean.digits` με section `ean`. Ο agent καλεί `get-skroutz-feed-rules` με `{ "sections": [ "ean" ] }` και λέει στον πελάτη τον κανόνα και πού διορθώνεται (το πεδίο EAN του προϊόντος). Ισχύουν και τα κοινά σφάλματα (`dc_agent_access_denied`, `dc_rate_limited`).

### Εύρεση προϊόντων με ελλιπή δεδομένα (spec 009)

Spec: `docs/specs/009-find-products-missing-data.md`. Ability `find-products-missing-data`: επίπεδο `read`, `readonly`, δικαίωμα `manage_options`, χωρίς preview token. Απαντά "ποια προϊόντα του feed δεν έχουν EAN, εικόνα, κατηγορία ή τιμή". Οι τιμές βγαίνουν από το χτίσιμο του feed (ίδιος κώδικας, τρέχουσες ρυθμίσεις και δεδομένα) για ένα παράθυρο προϊόντων. Δεν ξεκινά δημιουργία και δεν γράφει τίποτα (ούτε option, αρχείο, log, lock, meta): το `dicha_skroutz_feed_last_run` και το αρχείο feed μένουν ως έχουν.

| | |
|---|---|
| Είσοδος | `after_id` (ακέραιος, τουλάχιστον 0, προεπιλογή 0), `limit` (1 έως 100, προεπιλογή 50), `include_invalid` (boolean, προεπιλογή false), `include_image_size` (boolean, προεπιλογή false). Τα δύο boolean διαβάζονται όπως τα διαβάζει το WordPress: το κείμενο `"false"`, το `"0"` και το κενό κείμενο είναι false, κάθε άλλο κείμενο (π.χ. `"true"`) είναι true. Σε WordPress πριν το 7.2 το `"false"` περνά τον έλεγχο της εισόδου ως έχει, γι' αυτό το πρόσθετο το καθαρίζει το ίδιο. Η απάντηση δείχνει στα `include_invalid` και `include_image_size` την τιμή που εφαρμόστηκε. Τίποτα υποχρεωτικό, τίποτα άλλο δεν δέχεται (`ability_invalid_input`). |
| Έξοδος | `products` (ανά προϊόν με κενό: `product_id`, `name`, `type`, `edit_url`, `in_feed`, `problems`), `counts` (πάντα τα τέσσερα κλειδιά `ean`, `image`, `category`, `price`: πόσα προϊόντα της σελίδας έχουν κενό στο πεδίο), `scanned` (`products`, `in_feed_query`, `variations`, `too_large`, `unmatched`), `include_invalid`, `include_image_size`, `after_id`, `next_cursor`, `done`, `computed_at` (ISO 8601 UTC), `last_generation`. |
| Σελιδοποίηση | Περνάς το `next_cursor` ως `after_id` μέχρι `done` true (`next_cursor` null). Τα προϊόντα διαβάζονται κατά αύξον id, κανένα δεν εμφανίζεται δύο φορές. |

**`problems[]`** (ομάδες ανά προϊόν): `field` (`ean`, `image`, `category`, `price`), `code`, `section` (section του `get-skroutz-feed-rules`: `ean`, `image_link`, `category_name`, `price`), `rule` (rule id του spec 007, ή null), `feed_code` (`30`, `40`, `50` ή null), `in_feed`, `count`, `ids` (έως 10, entry ή id παραλλαγής ως strings), `value`: **πάντα κείμενο ή null** (null για `missing`, αλλιώς η τιμή ως κείμενο). Αν ένα προσφάτως ανεβασμένο πρόσθετο ή ένας agent δει αριθμό εδώ, είναι παλιά έκδοση: η απάντηση έσπαγε με `ability_invalid_output` όταν το `value` ήταν αριθμός (π.χ. μήκος EAN).

| `code` | Πότε | Διακόπτης |
|---|---|---|
| `missing` | Κενό πεδίο στο entry (`rule` π.χ. `ean.required`, `in_feed` true), ή το entry λείπει από το feed επειδή δεν έχει τιμή (`feed_code` `30`), εικόνα (`40`) ή κατηγορία (`50`) (`in_feed` false), ή δημοσιευμένη παραλλαγή χωρίς τιμή (`in_feed` false, `rule` null). | Πάντα. |
| `invalid` | Η τιμή σπάει αντικειμενικό κανόνα του Skroutz (π.χ. `ean.digits` για EAN με γράμματα). `value` η πρώτη τιμή ως κείμενο (έως 100 χαρακτήρες). Για κανόνα `max_length` (π.χ. `ean.max_length`) το `value` είναι το μήκος σε χαρακτήρες ως κείμενο, π.χ. `"14"`. | Μόνο με `include_invalid` true. |
| `image_too_small` | Η κύρια εικόνα έχει μεγάλη πλευρά κάτω από 1000 px (`image_link.min_size`). `value` `<πλάτος>x<ύψος>`. | Μόνο με `include_image_size` true. Το `include_invalid` δεν το ανοίγει. |

Η εικόνα που λείπει αναφέρεται πάντα. Δεν υπάρχει φίλτρο πεδίων: κάθε κλήση ελέγχει και τα τέσσερα.

**Όρια και συμπεριφορά:**

- Παράθυρο ανά κλήση: έως `limit` προϊόντα και το πολύ 500 στοιχεία (προϊόντα και παραλλαγές τους, μαζί με τις απενεργοποιημένες, γιατί το WooCommerce τις φορτώνει). Αν το όριο φτάσει νωρίτερα, η σελίδα τελειώνει πριν από το επόμενο προϊόν και το `next_cursor` δείχνει πού να συνεχίσεις. Γι' αυτό μια σελίδα μπορεί να έχει λιγότερα προϊόντα από το `limit`: συνέχισε με το `next_cursor`.
- `scanned.too_large`: προϊόντα με πάνω από 500 παραλλαγές (δημοσιευμένες και απενεργοποιημένες μαζί). Προσπερνιούνται χωρίς έλεγχο και δεν εμφανίζονται στο `products`. Το `explain-product` εξηγεί προϊόν μέχρι 1000 παραλλαγές, οπότε χρησιμοποίησέ το για αυτά (πάνω από 1000: `dicha_skroutz_feed_product_too_large`).
- Προϊόν που το feed το αφήνει έξω με σφάλμα (χωρίς εικόνα, κατηγορία ή με τιμή 0) δείχνει μόνο αυτά τα σφάλματα: το χτίσιμο δεν φτιάχνει κόμβο για αυτό, άρα το EAN του δεν ελέγχεται μέχρι να διορθωθούν.
- Προϊόντα εκτός feed για άλλο λόγο (εκτός αποθέματος, κρυφά, draft κ.λπ.) δεν εμφανίζονται: `explain-product`. Δεν ελέγχεται κατασκευαστής (το πρόσθετο βάζει `OEM` και το Skroutz το δέχεται), ούτε MPN, περιγραφή, διαθεσιμότητα, παραλλαγές "Any" ή φίλτρα.
- Παραλλαγή χωρίς τιμή αναφέρεται μόνο αν ο γονέας έχει entry ή σφάλμα. Απενεργοποιημένες παραλλαγές δεν αναφέρονται ποτέ.
- `scanned.unmatched` πάνω από 0: κόμβος ή σφάλμα που δεν αντιστοιχεί σε προϊόν του παραθύρου (μόνο φίλτρο developer στα ids μπορεί να το προκαλέσει). Escalate σε developer. Με το φίλτρο `dicha_skroutz_feed_custom_product_id` τα προϊόντα που το feed αφήνει έξω με σφάλμα (κωδικοί 30, 40, 50) μπαίνουν μόνο στο `unmatched`: αν είναι πάνω από 0, η λίστα των προϊόντων εκτός feed είναι ελλιπής.
- Τα φίλτρα `dicha_skroutz_feed_*` του πελάτη τρέχουν σε κάθε κλήση, όπως στο `explain-product`.
- Κόστος (τοπικές μετρήσεις, `docs/qa/009-measurements.md`): 100 απλά προϊόντα μία σελίδα κάτω από 1 s, 100 variable προϊόντα των 4 παραλλαγών περίπου 2 s και 1.500 queries, προϊόν των 500 παραλλαγών περίπου 3 s. Σε μεγάλο κατάλογο (50.000 προϊόντα) ο πλήρης έλεγχος είναι από 600 έως περίπου 1.700 κλήσεις (το χειρότερο όταν τα προϊόντα έχουν 250 έως 500 παραλλαγές, γιατί το παράθυρο κλείνει πριν από προϊόν που δεν χωράει και χτίζεται ένα προϊόν ανά κλήση), δηλαδή από περίπου 1 έως 6 ώρες διαδοχικών κλήσεων. Όριο ρυθμού: 60 κλήσεις ανάγνωσης το λεπτό ανά χρήστη (`dc_rate_limited`).
- Η προσωρινή αποθήκευση (object cache) πρέπει να μπορεί να αδειάσει μόνο την cache του αιτήματος, αλλιώς `dicha_skroutz_feed_preview_unavailable` (503), όπως στο `explain-product`.

**Σφάλματα της κλήσης:** `dicha_skroutz_feed_preview_unavailable` (503) και `dicha_skroutz_feed_preview_query_widened` (500), όπως στον πίνακα "Σφάλματα της κλήσης" των `explain-product`/`preview-product-entry`, καθώς και τα κοινά (`dc_agent_access_denied`, `dc_rate_limited`, `ability_invalid_input`). Το `dicha_skroutz_feed_preview_query_widened` δίνεται και από τα `explain-product` και `preview-product-entry` (πριν από την αλλαγή αυτή έχτιζαν όλον τον κατάλογο σε τέτοια περίπτωση).

**Σειρά για τον agent:** `find-products-missing-data` (ποια προϊόντα) → `explain-product` για ένα προϊόν (γιατί, πού διορθώνεται) → `get-skroutz-feed-rules` με το `section` της ομάδας (ο κανόνας). Ο agent λέει στον πελάτη τι βρήκε και πού διορθώνεται. Δεν συμπληρώνει EAN, εικόνες, κατηγορίες ή τιμές: τα πεδία προϊόντων τα αλλάζει άνθρωπος.

### Στατιστικά των τελευταίων δημιουργιών feed (spec 010)

Spec: `docs/specs/010-get-generation-stats.md`. Ability `get-generation-stats`: επίπεδο `read`, `readonly`, δικαίωμα `manage_options`, χωρίς preview token. Απαντά "πόση ώρα και μνήμη παίρνει το feed, πόσα προϊόντα μπήκαν, πέτυχαν οι τελευταίες δημιουργίες;" χωρίς να διαβάζει τα logs του WooCommerce (που δεν γράφουν τίποτα με log level `disabled`). Δεν ξεκινά δημιουργία και δεν γράφει τίποτα. Τα στοιχεία αποθηκεύονται στο τέλος κάθε δημιουργίας στην option `dicha_skroutz_feed_generation_stats` (autoload off, τα στοιχεία είναι δεδομένα και όχι ρύθμιση, άρα δεν υπάρχουν στο change log). Κρατιούνται οι 10 τελευταίες δημιουργίες για όλους τους τύπους feed μαζί.

| | |
|---|---|
| Είσοδος | `feed_type` (string, μόνο `a-z0-9_-`, έως 40 χαρακτήρες, προεπιλογή κενό = όλοι οι τύποι, π.χ. `skroutz`), `limit` (ακέραιος 1 έως 10, προεπιλογή 10: πόσες δημιουργίες επιστρέφονται το πολύ). Τίποτα υποχρεωτικό, τίποτα άλλο δεν δέχεται (`ability_invalid_input`). |
| Έξοδος | `runs` (νεότερη πρώτη, έως `limit`), `recorded` (πόσες δημιουργίες είναι αποθηκευμένες, όλων των τύπων), `max_runs` (10), `feed_type` (το φίλτρο), `last_generation` (ISO 8601 UTC της τελευταίας επιτυχημένης εγγραφής αρχείου, `dicha_skroutz_feed_last_run`, null αν ποτέ), `averages` και `max` (παρακάτω). |

**`averages` και `max`:** υπολογίζονται μόνο από τις δημιουργίες με `result` = `success` ανάμεσα σε αυτές που επιστρέφονται, δηλαδή μετά το `feed_type` και το `limit`. Αν καμία δεν πέτυχε, και τα δύο είναι null ολόκληρα (ένας έλεγχος: αν `averages` είναι null, δεν υπάρχουν επιτυχημένες δημιουργίες στο παράθυρο).
- `averages`: `duration_seconds`, `memory_peak_mb`, `memory_growth_mb` (2 δεκαδικά), `memory_peak_percent` (1 δεκαδικό), `products_exported`, `products_skipped` (ακέραιοι), `runs_counted` (πόσες επιτυχημένες μπήκαν στον μέσο όρο). Κάθε πεδίο μετράει μόνο τις τιμές που δεν είναι null: το `memory_growth_mb` μπορεί να είναι null ως μέσος όρος αν όλες οι δημιουργίες το έχουν null.
- `max`: `duration_seconds`, `memory_peak_mb`, `memory_peak_percent`, το μέγιστο κάθε πεδίου χωριστά (δεν είναι απαραίτητα από την ίδια δημιουργία). Null για πεδίο χωρίς τιμές.
- Δεν είναι κείμενο περίληψης: είναι αριθμοί. Οι αποτυχημένες (`failed`, `lock_lost`) δεν μετράνε, άρα δες και τα `runs`.

**Πεδία κάθε `runs[]`:** `feed_type`, `started_at` (ISO 8601 UTC), `duration_seconds`, `result`, `trigger`, `products_queried` (ids που επέστρεψε το query προϊόντων), `products_exported` (στοιχεία `<product>` που γράφτηκαν, ένα variable προϊόν μπορεί να δώσει πολλά), `products_skipped` (στοιχεία που έμειναν έξω λόγω σφάλματος), `memory_start_mb`, `memory_peak_before_mb`, `memory_peak_mb`, `memory_growth_mb`, `memory_limit_mb`, `memory_peak_percent`, `errors` (έως 3 μηνύματα των 200 χαρακτήρων).

| `result` | Σημασία |
|---|---|
| `success` | Η δημιουργία τελείωσε και το αρχείο γράφτηκε. |
| `failed` | Το αρχείο δεν γράφτηκε (υπάρχουν `errors`, με τη διαδρομή του φακέλου στον server). Δες το σύμπτωμα "XML feed generation failed". |
| `lock_lost` | Άλλη δημιουργία πήρε το lock (το δικό μας έληξε μετά από 30 λεπτά): η δημιουργία σταμάτησε χωρίς να γράψει αρχείο. |

| `trigger` | Τι την ξεκίνησε |
|---|---|
| `action_scheduler` | Το προγραμματισμένο action `dicha_skroutz_feed_generation` (και WP-CLI `action-scheduler run`). |
| `manual` | Το κουμπί **Update XML feed**. |
| `wp_cli` | `wp dicha-skroutz-xml generate`. |
| `server_cron` | Το script `includes/dicha-skroutz-feed-create-cron.php`. |
| `other` | Κώδικας που κάλεσε τη δημιουργία αλλιώς. |

**Όρια και συμπεριφορά:**

- Δεν καταγράφονται: δημιουργία που κόπηκε πριν τελειώσει (fatal error, χρονικό όριο, exception: τις δείχνουν τα `get-status` και `get-last-errors`) και δημιουργία που αρνήθηκε το lock (`get-status` → `generation_running`). Ούτε προεπισκοπήσεις (`explain-product` κ.λπ.).
- Η μνήμη κορυφής (`memory_peak_mb`) είναι της όλης διεργασίας PHP, άρα μπορεί να περιλαμβάνει δουλειά πριν από τη δημιουργία (π.χ. άλλα Action Scheduler actions). Όταν αυτή η δουλειά έφτασε στην κορυφή (`memory_peak_mb` όχι πάνω από `memory_peak_before_mb`), το `memory_growth_mb` είναι null: η αύξηση της δημιουργίας δεν είναι γνωστή. Μην το διαβάζεις ως 0. Σε μικρούς καταλόγους (λίγα προϊόντα) είναι συχνά null: η μνήμη μετριέται σε κομμάτια των 2 MB και η δημιουργία χωράει στην κορυφή που έχει ήδη φτάσει το PHP στην εκκίνηση του WordPress και του WooCommerce, άρα η κορυφή δεν ανεβαίνει. Δεν είναι σφάλμα. Σε μεγάλο κατάλογο η δημιουργία ανεβάζει την κορυφή και η αύξηση φαίνεται.
- `memory_peak_percent` είναι το `memory_peak_mb` προς το `memory_limit_mb` (null αν το όριο είναι 0). Κοντά στο 100: αύξηση του `memory_limit` (πάροχος).
- Τα μηνύματα `errors` περιέχουν τη διαδρομή του φακέλου στον server: δεν τα επικολλάς σε δημόσιο χώρο.
- Δύο διαφορετικοί τύποι feed που τελειώνουν την ίδια στιγμή μπορεί να χάσουν μία εγγραφή (δεν χάνεται ποτέ το feed).
- Ο πελάτης δεν έχει οθόνη για αυτά. Η option σβήνεται στην απεγκατάσταση.
- Το action `dicha_skroutz_feed/generation/finished` για developers: `docs/developer.md` → "Public filters and actions".
- Όριο ρυθμού: 60 κλήσεις ανάγνωσης το λεπτό ανά χρήστη (`dc_rate_limited`). Κοινά σφάλματα: `dc_agent_access_denied`, `ability_invalid_input`.

**Σειρά για τον agent:** `get-generation-stats` (πόση ώρα, αν πέτυχε) → `get-status` και `get-last-errors` (αν λείπουν δημιουργίες) → `find-products-missing-data` ή `explain-product` (ποια προϊόντα μένουν έξω και γιατί). Ο agent δεν υπόσχεται ότι αύξηση μνήμης λύνει το πρόβλημα και δεν ξεκινά δημιουργία.

### Ονόματα τιμών των λιστών: `list-setting-values` (spec 011)

Spec: `docs/specs/011-list-setting-values.md`. Ability `list-setting-values`: επίπεδο `read`, `readonly`, δικαίωμα `manage_options`, χωρίς preview token. Δεν γράφει τίποτα (ούτε option, transient ή cache). Δέκα ρυθμίσεις αποθηκεύουν ids ή slugs: `filter_categories` (ids όρων `product_cat`), `filter_tags` (ids όρων `product_tag`), και `manufacturer`, `color`, `size`, `title_attributes` (slugs χαρακτηριστικών χωρίς `pa_`· τα `manufacturer` και `title_attributes` δέχονται και κλειδιά ταξινομιών μαρκών: `pwb-brand`, `yith_product_brand`, `woo__product_brand` για το WooCommerce Brands· το `yith_product_brand` προσφέρεται και διαβάζεται μόνο όσο το πρόσθετο YITH Brands είναι ενεργό, αλλιώς λείπει από τις επιλογές). Τα `season`, `size_fit`, `author` και `country_of_origin` αποθηκεύουν ένα slug χαρακτηριστικού στο κλειδί `attribute` του αντικειμένου τους: το `stored` έχει ένα στοιχείο όταν το `attribute` δεν είναι κενό (όποια κι αν είναι η πηγή), αλλιώς `[]`, με `value_kind` `attribute_slug` και `taxonomy` `null`. Για να αλλάξει, στέλνεται ολόκληρο το αντικείμενο στο `update-setting`. Παράδειγμα για το `season` με `attribute` `yliko`: `"stored": [ { "value": "yliko", "name": "Υλικό", "path": null, "exists": true } ], "stored_count": 1`. Το `list-settings` δείχνει μόνο `["15","27"]`: η περιγραφή κάθε μίας από τις έξι πρώτες τελειώνει με "Names, and the ids of values not stored yet: list-setting-values." και στέλνει τον agent εδώ.

| Είσοδος | Τιμές |
|---|---|
| `setting` (υποχρεωτικό) | μία από τις δέκα ρυθμίσεις |
| `search` | έως 100 χαρακτήρες, ταιριάζει όνομα ή slug (χωρίς διάκριση πεζών/κεφαλαίων), `""` = όλα |
| `values` | έως 100 strings (ids ή slugs): μια προτεινόμενη λίστα που επιστρέφεται ως `resolved` με ονόματα |
| `offset` | 0 έως 100000, προεπιλογή 0 |
| `limit` | 0 έως 100, προεπιλογή 50 (το 0 δεν επιστρέφει `matches`) |

Έξοδος: `setting`, `value_kind` (`term_id` ή `attribute_slug`), `taxonomy` (`product_cat`, `product_tag` ή `null`), `stored` (η τρέχουσα τιμή με ονόματα, έως 200), `stored_count` (όλες οι αποθηκευμένες τιμές, μπορεί να ξεπερνά το 200), `resolved`, `matches` (μία σελίδα τιμών που δέχεται η ρύθμιση: όροι με αύξοντα id, χαρακτηριστικά με τη σειρά της φόρμας), `offset`, `next_offset` (`null` στην τελευταία σελίδα). Κάθε στοιχείο: `value` (ό,τι δέχεται το `update-setting`), `name` (χωρίς HTML entities), `path` (μόνο για κατηγορίες, π.χ. `Men > Shoes`, αλλιώς `null`), `exists`.

- `exists` = `false` σημαίνει σβησμένο ή λάθος γραμμένο id/slug (`name` και `path` είναι `null`). Αρνητικά, δεκαδικά ή μη αριθμητικά ids δεν είναι ids. Για το `color` ένα κλειδί μάρκας δεν είναι έγκυρη τιμή.
- Βρίσκει ids νέων τιμών (`search`, σελίδες με `next_offset`) και δείχνει τα ονόματα μιας προτεινόμενης λίστας (`values`) πριν ζητηθεί preview του `update-setting`: ο agent δείχνει τα ονόματα στον άνθρωπο. Πλήρης περιήγηση 5.000 κατηγοριών: 50 κλήσεις στο όριο των 60 αναγνώσεων το λεπτό.
- Το `update-setting` δεν αλλάζει: δέχεται ακόμη ids που δεν υπάρχουν. Όποιος πρέπει να το ξέρει βλέπει `exists` false.
- Σφάλματα: `dicha_skroutz_feed_unknown_setting` (πίνακας κωδικών παραπάνω), `ability_invalid_input`, `dc_agent_access_denied`, `dc_rate_limited`.

### Προαιρετικά πεδία προϊόντος: Season, Size Fit, Author, Country of Origin (spec 013)

Spec: `docs/specs/013-season-sizefit-author-origin.md`. Καμία νέα ability: τα πεδία διαβάζονται και αλλάζουν με τις υπάρχουσες (`list-settings`, `update-setting`, `list-setting-values`, `get-status`, `preview-product-entry`, `explain-product`, `get-skroutz-feed-rules`). Οθόνη: **Digital Challenge → Skroutz/BestPrice XML**, ενότητα **Optional product data** (μεταξύ των δεδομένων και του log).

**Τέσσερις ρυθμίσεις τύπου `object`** (id = όνομα node): `season`, `size_fit`, `author`, `country_of_origin`. Κάθε τιμή είναι αντικείμενο με τέσσερα κλειδιά strings, `"source"`, `"attribute"`, `"meta_key"`, `"text"`. Κλειδί που λείπει γίνεται `""`. Παράδειγμα: `{ "source": "attribute", "attribute": "yliko", "meta_key": "", "text": "" }`.

| `source` | Τι γράφεται στο node | Σημειώσεις |
|---|---|---|
| `""` | τίποτα | Not used (προεπιλογή). Χωρίς καμία πηγή, το feed είναι byte για byte το ίδιο με πριν. |
| `attribute` | τα ονόματα των όρων του χαρακτηριστικού `attribute` (slug όπως στο Products → Attributes, χωρίς `pa_`), με `, ` ανάμεσα | Μόνο χαρακτηριστικά ταξινομίας. Χαρακτηριστικό που χρησιμοποιείται για παραλλαγές σε variable προϊόν δίνει `""`. |
| `meta` | η τιμή του custom field `meta_key` του προϊόντος | Scalar ως string· πίνακας από scalars ενώνεται με `, `· ό,τι άλλο δίνει `""`. Εσωτερικά κλειδιά (π.χ. `_sku`) διαβάζονται κανονικά. |
| `text` | το `text` | **Μόνο** στο `country_of_origin`. Για τα άλλα τρία το `text` είναι πάντα `""` και το `text` ως `source` δεν γίνεται δεκτό. |

Κανόνες:

- Η τιμή διαβάζεται από το προϊόν, και για variable προϊόν **από το parent**, ποτέ από τις παραλλαγές (απόφαση Theo, 2026-12-04). Μετά το `trim`, κόβεται στους 1.024 χαρακτήρες.
- Κενή τιμή = **δεν γράφεται node** (ποτέ `<season></season>`).
- Στο `country_of_origin`, με `source` `attribute` ή `meta` και μη κενό `text`, το `text` γράφεται για τα προϊόντα που δεν έχουν δική τους τιμή. Με `source` `text` γράφεται σε όλα.
- Τα nodes είναι τα **τελευταία** του προϊόντος (μετά από το `variations`) και γράφονται σε CDATA (`dicha_skroutz_feed_fields_in_cdata`). Τα ονόματα όρων αποκωδικοποιούνται (`&amp;` γίνεται `&`).
- Το `text` έως 255 χαρακτήρες· `attribute` και `meta_key` έως 255.
- Το ίδιο χαρακτηριστικό σε δύο πεδία επιτρέπεται, δεν ελέγχεται.
- Στο BestPrice: διαβάζει το ίδιο αρχείο και αγνοεί αγνώστους nodes (δήλωση Theo, δεν υπάρχει δημόσια προδιαγραφή BestPrice).

**`get-status`, check `optional_fields`:** μηνύματα στον πίνακα των ελέγχων παραπάνω. Ο πελάτης, όχι ο agent, διορθώνει την πηγή ή την απενεργοποιεί (Not used).

**`list-setting-values`:** για κάθε ένα από τα τέσσερα δίνει το slug του χαρακτηριστικού με το όνομά του (`value_kind` `attribute_slug`). Δείχνει μόνο το `attribute`, όχι το `meta_key` ή το `text` (αυτά φαίνονται στο `list-settings`). Για αλλαγή, ο agent διαβάζει πρώτα το `list-settings` και στέλνει στο `update-setting` ολόκληρο το αντικείμενο.

**`update-setting`:** preview και token όπως σε κάθε ρύθμιση. Το `after` δείχνει και τα τέσσερα κλειδιά. Ο άνθρωπος πρέπει να δει στο preview τι θα δημοσιευτεί: ένα `meta_key` μπορεί να βγάλει **οποιοδήποτε** meta του προϊόντος στο δημόσιο feed, γι' αυτό η αλλαγή θέλει πάντα το ρητό ναι του πελάτη. Το αντικείμενο περνά από τον ίδιο sanitizer με τη φόρμα (σχήμα της φόρμας `attribute:<slug>` ή σχήμα αντικειμένου). Άγνωστο `source` γίνεται `""`.

**Προειδοποιήσεις κόμβου:** rule ids `season.max_length` (100), `size_fit.max_length` (100), `author.max_length` (255), `country_of_origin.max_length` (255), μήνυμα `The value is longer than Skroutz allows.`, και `general.html` (αν η τιμή έχει HTML, π.χ. `<b>`). Εμφανίζονται στα `warnings` των `explain-product` και `preview-product-entry` (το `find-products-missing-data` κοιτά μόνο ean, image, category, price). Το μήκος μετριέται σε χαρακτήρες. **Το πρόσθετο δεν κόβει και δεν καθαρίζει** την τιμή (μόνο στους 1.024): ο πελάτης διορθώνει την τιμή στο προϊόν. Οι προειδοποιήσεις δεν βγάζουν το προϊόν από το feed. Ο κανόνας του Skroutz, από `get-skroutz-feed-rules` με `{ "sections": [ "season" ] }` (ή `size_fit`, `author`, `country_of_origin`): πεδίο μόνο σε επίπεδο προϊόντος, προαιρετικό· για Author και Country, ένα Specification με το ίδιο όνομα αγνοείται από το Skroutz.

**Change log:** κάθε αλλαγή των τεσσάρων (φόρμα: `via` `admin`, `update-setting`: `via` `ability` με `reason`) είναι μία εγγραφή με `setting` `season` / `size_fit` / `author` / `country_of_origin` και `before` / `after` ολόκληρα τα αντικείμενα (το `before` είναι `null` στην πρώτη αποθήκευση). Διαβάζεται με `list-setting-changes` και το `setting` ως φίλτρο. Αν το αντικείμενο ξεπεράσει το όριο του log (1000 bytes JSON) φαίνεται ως `hidden` `too_large`.

**Όρια:**

- Με πολλά προϊόντα τα πεδία αυξάνουν τη μνήμη της δημιουργίας (βλ. το σύμπτωμα "Η δημιουργία του feed σταματά χωρίς σφάλμα...").
- Δεν υπάρχει μετάφραση WPML για Fixed text. Τα custom fields είναι του καταστήματος και μεταφράζονται εκεί.
- Δεν υπάρχει πηγή για variations, ούτε Fixed text για Season, Size Fit, Author, ούτε ταξινομίες εκτός χαρακτηριστικών.
- Δεν έχει επαληθευτεί αν ο validator του Skroutz (`validator.skroutz.gr`) δέχεται τα νέα nodes σε ένα μόνο προϊόν· ό,τι πει ο πελάτης για απόρριψη πηγαίνει σε developer.

### Outlet και Expiration Date (spec 014)

Spec: `docs/specs/014-outlet-expiration-date.md`. Οθόνη: **Digital Challenge → Skroutz/BestPrice XML**, ενότητα **Optional product data** (έξι γραμμές τώρα). Οι δύο νέες ρυθμίσεις διαβάζονται και αλλάζουν με τις υπάρχουσες abilities (`list-settings`, `update-setting`, `list-setting-values`, `get-status`, `preview-product-entry`, `explain-product`, `get-skroutz-feed-rules`) και υπάρχουν δύο νέες abilities για τα προϊόντα (παρακάτω).

**Δύο ρυθμίσεις τύπου `object`** (id = όνομα node): `outlet`, `expiration_date`. Κάθε τιμή είναι αντικείμενο με strings. Το `outlet` έχει πέντε κλειδιά: `source`, `attribute`, `meta_key`, `text`, `tag`. Το `expiration_date` τέσσερα (χωρίς `tag`). Τα `attribute` και `text` είναι πάντα `""` και στα δύο. Κλειδί που λείπει γίνεται `""`. Παραδείγματα: `{ "source": "tag", "attribute": "", "meta_key": "", "text": "", "tag": "80" }`, `{ "source": "plugin_field", "attribute": "", "meta_key": "", "text": "" }`.

| Πεδίο | `source` που δέχεται | Τι γράφεται |
|---|---|---|
| `outlet` | `""`, `tag`, `meta`, `plugin_field` | Node `outlet` = `Y` μόνο. Ποτέ `N` σε επίπεδο προϊόντος. Σε προϊόν με παραλλαγές μεγέθους το `<outlet>` γράφεται `Y` μέσα σε κάθε `<variation>` που είναι outlet (δική της τιμή, αλλιώς του προϊόντος) και όχι στο προϊόν. Ποτέ `N`. |
| `expiration_date` | `""`, `meta`, `plugin_field` | Node `expiration_date` (CDATA, έως 255), από το προϊόν ή το parent, για κάθε entry του variable προϊόντος. Ποτέ από παραλλαγή. |

- `tag`: ο term id μιας ετικέτας προϊόντος ως ψηφία. Ταιριάζει μόνο στο προϊόν (όχι στην παραλλαγή). Με WPML ταιριάζει και το id της ελληνικής μετάφρασης της ετικέτας.
- `plugin_field`: διαβάζει τα meta του πρόσθετου (`dicha_skroutz_feed_is_outlet`, `dicha_skroutz_feed_expiry_date`).
- Τιμές outlet (κάθε πεζότητα): `Y`, `Yes`, `1`, `true`, `on`, `Ναι` → `Y`· `N`, `No`, `0`, `false`, `off`, `Όχι`, `Οχι` → `N`· άλλο → καμία τιμή.
- Στο feed γράφονται τα nodes στο τέλος του προϊόντος: `outlet`, μετά `expiration_date`. Χωρίς καμία πηγή, το feed είναι byte για byte το ίδιο με πριν.

**Meta προϊόντος.** `dicha_skroutz_feed_is_outlet`: σε προϊόν `yes` ή απών (το ξε-τσεκάρισμα σβήνει το meta, ποτέ `no`)· σε παραλλαγή `yes`, `no` ή απών ("Same as parent", προεπιλογή). `dicha_skroutz_feed_expiry_date`: `YYYY-MM-DD`, μόνο σε simple και variable προϊόντα, απών όταν δεν υπάρχει. Δεν σβήνονται στην απεγκατάσταση. Δεν υπάρχει πεδίο ημερομηνίας σε παραλλαγή.

**Καρτέλα Export Feeds του προϊόντος** (μόνο για πεδίο με `source` `plugin_field`): τετραγωνάκι **Skroutz outlet**, επιλογέας ημερομηνίας **Expiration date**, και σε κάθε παραλλαγή λίστα **Skroutz outlet** (**Same as parent**, **Yes**, **No**). Το πρόσθετο δεν κρατά ιστορικό αλλαγών των πεδίων προϊόντος, ούτε για αποθήκευση από την οθόνη ούτε από βοηθό.

**`get-status`, check `optional_fields`:** μηνύματα στον πίνακα των ελέγχων παραπάνω. Ο πελάτης διορθώνει την πηγή ή βάζει Not used.

**`list-setting-values`, `setting` `outlet`:** `"value_kind": "term_id"`, `"taxonomy": "product_tag"`, `stored` η ετικέτα με `value`, `name`, `exists` (`false` όταν η ετικέτα σβήστηκε). Για το `expiration_date` δεν υπάρχει τιμή-λίστα.

**Προειδοποιήσεις κόμβου** (στα `warnings` των `explain-product` και `preview-product-entry`, δεν βγάζουν το προϊόν από το feed):

| Rule id | Μήνυμα | Πότε |
|---|---|---|
| `outlet.yes_no` | `The value is not Y, N, Yes or No.` | Τιμή του node `outlet` εκτός `Y`, `N`, `Yes`, `No`. Ο κώδικας του πρόσθετου γράφει μόνο `Y`, οπότε δεν προκύπτει από τις τιμές του. |
| `variation_outlet.yes_no` | `The value is not Y, N, Yes or No.` | Το ίδιο, για το `outlet` μέσα σε `<variation>`. |
| `expiration_date.max_length` | `The value is longer than Skroutz allows.` | Πάνω από 255 χαρακτήρες. |
| `expiration_date.date_format` | `The date is not in the format YYYY-MM-DD that Skroutz recommends.` | Η τιμή δεν είναι έγκυρη ημερομηνία `YYYY-MM-DD` (δεν μετατράπηκε). |

`get-skroutz-feed-rules` έχει πλέον 36 ενότητες: `{ "sections": [ "outlet" ] }` (ή `expiration_date`, `variation_outlet`). Το Skroutz γράφει μήκος 1 αλλά δέχεται `Y`, `N`, `Yes`, `No`: το πρόσθετο γράφει μόνο `Y`.

#### `update-product-fields` (write, επίπεδο `read_changes`, `destructive` false)

- Σημειώνει προϊόντα ή παραλλαγές outlet και βάζει ή σβήνει ημερομηνίες, στα πεδία της καρτέλας Export Feeds. Δεν αλλάζει ρύθμιση, τιμή, απόθεμα ή άλλο meta. Δύο βήματα: πρώτα preview (χωρίς `preview_token`), μετά **ακριβώς η ίδια είσοδος** με το `preview_token`, μόνο αφού ο άνθρωπος είπε ρητά ναι. Το token ισχύει 10 λεπτά, μία φορά, και δένεται με τον χρήστη, την είσοδο και τα αποθηκευμένα meta των προϊόντων. 20 εγγραφές το λεπτό.
- Δικαιώματα: `edit_products` για την κλήση και `edit_post` σε κάθε στοιχείο.
- Είσοδος: `items` (1 έως 50, το schema δεν δέχεται περισσότερα· κάθε στοιχείο `{ product_id, outlet, expiration_date }`, το κάθε id μία φορά) και `preview_token`. Δεν υπάρχει `reason`.
  - `outlet`: `"yes"`· `"no"` (προϊόν: σβήνει το meta· παραλλαγή: αποθηκεύει `no`)· `"same"` (μόνο παραλλαγές: σβήνει το meta, "Same as parent")· `""` ή παραλειπόμενο: καμία αλλαγή.
  - `expiration_date`: `YYYY-MM-DD`, `"clear"` (σβήνει), `""` ή παραλειπόμενο: καμία αλλαγή. Μόνο simple και variable προϊόντα.
- Όλα ή τίποτα: αν έστω ένα στοιχείο είναι άκυρο, `dicha_skroutz_feed_invalid_items` (400) με έναν λόγο ανά στοιχείο και τίποτα δεν αλλάζει. Αν κάθε τιμή είναι ήδη η αποθηκευμένη, `dicha_skroutz_feed_nothing_to_change` (422).
- Preview: `{ "applied": false, "preview": { "lines": [ { product_id, parent_id, name, field, before, after, read_by_feed } ], "count", "notices", "effect": "The next feed generation writes these values. The change is not kept in the change log." }, "preview_token", "expires_in": 600, "message" }`. `before`, `after` είναι οι τιμές του meta (`""` = απών). `parent_id` είναι ο γονέας για παραλλαγή, αλλιώς `null`.
- **`read_by_feed`** είναι `true` μόνο όταν η πηγή του πεδίου είναι τώρα `plugin_field`. Όταν δεν είναι, το preview και το αποτέλεσμα έχουν ένα notice ανά πεδίο, π.χ. `Outlet uses the source Product tag, not the field on the product page: the value is stored, but the feed does not use it until the source of Outlet is Field on the product page (update-setting outlet).` Η εγγραφή γίνεται παρ' όλα αυτά. Ο agent το λέει στον άνθρωπο πριν πάρει το ναι, και ζητά αλλαγή της πηγής με `update-setting` (με δική του συγκατάθεση) αν χρειάζεται.
- Apply: `{ "applied": true, "result": { "count", "notices" }, "message" }`. Το `message` είναι `Applied. Product field changes are not kept in the change log.` και η περιγραφή της ability το λέει: η αλλαγή **δεν** καταγράφεται πουθενά, το `list-setting-changes` δεν την δείχνει και το πρόσθετο δεν κρατά ιστορικό των πεδίων προϊόντος. Για να αναιρεθεί, ξανακαλείται το `update-product-fields` με τις προηγούμενες τιμές του preview (ο agent τις κρατά από το preview). Η ability δεν λέει πλέον ψευδώς "kept in the change log": αν το δεις σε απάντηση, το site έχει παλιά έκδοση.
- Επαλήθευση: `php wp-cli post meta get <id> dicha_skroutz_feed_is_outlet`. Η ability δεν ξεκινά δημιουργία του feed: το αρχείο αλλάζει στην επόμενη δημιουργία.

**Όρια:**

- Μέχρι 50 στοιχεία ανά κλήση του `update-product-fields`.
- Με πολλά προϊόντα και ημερομηνία ή Outlet σε όλα, η μνήμη του βήματος XML αυξάνεται (έως περίπου 350 MB στο χειρότερο σενάριο σε 290.000 nodes, εκτός `memory_limit`). Μαζί με τα πεδία του spec 013 μπορεί να φτάσει περίπου 1,1 GB: σε hosting με όριο διεργασίας η δημιουργία μπορεί να σταματήσει χωρίς σφάλμα PHP (βλ. "Η δημιουργία του feed σταματά χωρίς σφάλμα...").
- Δεν υπάρχει: ημερομηνία ανά παραλλαγή, εξαίρεση προϊόντων με ληγμένη ημερομηνία, γρήγορη/μαζική επεξεργασία, στήλη στη λίστα προϊόντων, εισαγωγή CSV των νέων meta.
- Δεν έχει επαληθευτεί: αν το Skroutz κρατά ένα προϊόν outlet όταν το `<outlet>` χαθεί, πώς αντιμετωπίζει ληγμένη ή μη `YYYY-MM-DD` ημερομηνία, και αν ο validator (`validator.skroutz.gr`) δέχεται `<outlet>` σε ένα μόνο προϊόν ή `<outlet>Y</outlet>` σε παραλλαγή. Αναφορά πελάτη για απόρριψη πηγαίνει σε developer.

### Specifications (spec 016)

Spec: `docs/specs/016-specifications.md`. Οθόνη: **Digital Challenge → Skroutz/BestPrice XML**, ενότητα **Optional product data**, έβδομη γραμμή **Specifications** (multi-select με όλα τα χαρακτηριστικά, έως 10 επιλογές). Καμία νέα ability: η ρύθμιση διαβάζεται και αλλάζει με τις υπάρχουσες (`list-settings`, `update-setting`, `list-setting-values`, `get-status`, `preview-product-entry`, `explain-product`, `get-skroutz-feed-rules`). `get-last-errors`: καμία νέα περιοχή (χαρακτηριστικό χωρίς όρους δεν είναι σφάλμα).

**Ρύθμιση `specifications`** (τύπος `list`, label `Specifications`): πίνακας από slugs χαρακτηριστικών χωρίς `pa_`. Παράδειγμα: `[ "yliko", "availability" ]`. Το `update-setting` δέχεται ολόκληρη τη νέα λίστα (JSON array), έως 10 (τα πρώτα 10 κρατούνται, ένα preview με 11 δείχνει μόνο τα 10)· `[]` την αδειάζει. Περνά από τον ίδιο sanitizer με τη φόρμα. Preview και token όπως σε κάθε ρύθμιση, με ρητό ναι του πελάτη.

**Τι γράφεται.** Ανά επιλεγμένο χαρακτηριστικό που έχει το προϊόν: `<spec name="<label>"><![CDATA[<όροι χωρισμένοι με ", ">]]></spec>`, στη σειρά των χαρακτηριστικών του προϊόντος. Παράδειγμα: `<specifications><spec name="Υλικό"><![CDATA[Μέταλλο, Ξύλο]]></spec></specifications>`. Το `spec` είναι στη λίστα του φίλτρου `dicha_skroutz_feed_fields_in_cdata`. Κανόνες παράλειψης, παραλλαγές και όνομα: βλ. το σύμπτωμα "Τα Specifications δεν φαίνονται στο feed...".

**`get-status`, check `optional_fields`:** `In use: ..., Specifications (<n> attribute(s)).` και `attention` `Specifications: the attribute <slug> does not exist.` (βλ. πίνακα ελέγχων). Ο πελάτης, όχι ο agent, βγάζει το slug.

**`list-setting-values`, `setting` `specifications`:** `"value_kind": "attribute_slug"`, `"taxonomy": null`, `stored`: `[ { "value": "yliko", "name": "Υλικό", "path": null, "exists": true } ]` (`exists` false για σβησμένο χαρακτηριστικό).

**`preview-product-entry`, `explain-product`:** το `preview-product-entry` επιστρέφει στα `entries` το node `specifications` ως αντικείμενο όνομα → τιμή (το τελευταίο κλειδί του entry, χωρίς κενά και χωρίς χαρακτήρες ελέγχου), ένα ανά entry· σε variable προϊόν κάθε entry έχει τη δική του τιμή. Ένα spec που παραλείφθηκε (ο κόμβος του έχει τιμή) απλώς δεν υπάρχει στο αντικείμενο: δεν υπάρχει ξεχωριστό μήνυμα. Το `explain-product` επιστρέφει το κλειδί `specifications`: τα ζεύγη όνομα → τιμή του node του entry που έχει το προϊόν που ρωτήθηκε (για παραλλαγή, του entry που τη χωράει), ή `null` όταν το entry δεν έχει node `specifications` ή το node είναι κενό. Δείχνει επίσης τα `warnings` του entry (και το `specifications.html`).

**Προειδοποίηση κόμβου:** rule id `specifications.html`, μήνυμα `The value contains HTML.`, ενότητα και πεδίο `specifications`, τιμή `<όνομα>: <τιμή>`. Ελέγχεται κάθε ζεύγος (HTML στο όνομα ή στην τιμή). Δεν βγάζει το προϊόν από το feed και δεν έχει όριο μήκους.

**`get-skroutz-feed-rules`:** πλέον 37 ενότητες. `{ "sections": [ "specifications" ] }` τελειώνει με `Plugin checks: specifications.html`. Το `other_fields` κρατά μόνο Wholesale Price και InStock. Ο κανόνας του Skroutz: δεν επιτρέπεται HTML, αν το ίδιο `name` εμφανιστεί δύο φορές μετράει η τελευταία, και ένα spec για πληροφορία που έχει δικό της πεδίο (`manufacturer`, `mpn`, `color`, `size`, `author`, `country_of_origin`) αγνοείται.

**Change log:** κάθε αλλαγή είναι μία εγγραφή με `setting` `specifications` και `before` / `after` ολόκληρη τη λίστα (`via` `admin` από τη φόρμα, `ability` από το `update-setting`). Διαβάζεται με `list-setting-changes`.

**Όρια:**

- Έως 10 χαρακτηριστικά. Λόγος: περίπου 1,2 KB libxml ανά spec ανά entry (έξω από το `memory_limit`), 290.000 entries με 10 specs περίπου 3,6 GB πριν και 2,0 GB μετά την αλλαγή του `saveXML()` (spec 016, task 4). Το streaming του XML (F-UP-013-01) θα επέτρεπε μεγαλύτερο όριο.
- Μόνο χαρακτηριστικά ταξινομίας (`pa_*`). Όχι custom χαρακτηριστικά ανά προϊόντα, όχι δικό όνομα ανά χαρακτηριστικό, όχι μετάφραση του label, όχι specs μέσα σε `<variation>` μεγέθους.
- Δεν έχει επαληθευτεί: πώς το Skroutz αποφασίζει ότι ένα spec επαναλαμβάνει ένα πεδίο, όριο στον αριθμό ή το μήκος των specs, και αν ο validator (`validator.skroutz.gr`) δέχεται `<specifications>` μετά από το `<variations>` ή CDATA σε `<spec>`. Αναφορά πελάτη για απόρριψη πηγαίνει σε developer.
- Μετά από μια αλλαγή, το feed αλλάζει μόνο στην επόμενη δημιουργία, που ξεκινά άνθρωπος.

### Ιδιωτικό URL του feed και abilities (spec 017)

Καμία νέα ability. Η κατάσταση διαβάζεται με το `get-status` (check `feed_url`, `details.feed_file_name`, βλ. παραπάνω) και η ενεργοποίηση γίνεται με τις υπάρχουσες:

- **`update-setting`, `setting` `private_file_name`** (label `Private feed URL`, enum `"yes"` = `On: random part in the file name`, `""` = `Off: guessable file name`, επίπεδο `read_changes`, preview ναι). Το preview δείχνει `before` `null` (ή `""`) και `after` `"yes"`. Η τιμή `""` δεν αλλάζει τίποτα όταν είναι ήδη `yes`. Η εφαρμογή: το τρέχον feed παίρνει αμέσως και το νέο URL (hard link, ή μετά την επόμενη δημιουργία σε host χωρίς hard links), το `skroutz.xml` μένει και ανανεώνεται. Τίποτα από όσα διαβάζει το Skroutz δεν αλλάζει, αλλά **ο πελάτης πρέπει μετά να αλλάξει το URL στο Skroutz, στο BestPrice και σε κάθε άλλο marketplace**. Πες του το **πριν** ζητήσεις το ναι.
- **`update-setting`, `setting` `feed_file_key`**: αρνείται (`dc_not_changeable`, secret, `agent` false). Το `update-setting` `private_file_name` με `""` όταν είναι ήδη `yes` απορρίπτεται (`dc_value_rejected`, μονόδρομο).
- **`list-settings`**: το `feed_file_key` έχει `secret` true και `value` `null`. Το `private_file_name` έχει `value` `yes` ή κενό.
- **`list-setting-changes`**: το `private_file_name` φαίνεται (`via` `admin` ή `ability`, `null` → `"yes"`). Το `feed_file_key` φαίνεται με `hidden` `secret` (ότι άλλαξε, ποτέ η τιμή). Το κλειδί γράφεται και με την ενεργοποίηση σε νέα εγκατάσταση και με το **Change the private URL**.
- **`get-last-errors`**: καμία νέα περιοχή. Ένα παλιό URL που μένει είναι κατάσταση του `get-status`. Μια αποτυχία ανανέωσης του παλιού αρχείου φαίνεται στα σφάλματα της δημιουργίας και στο log (`Could not update the old feed file: ...`). Τα μηνύματα έχουν `[hidden]` αντί του τυχαίου κομματιού.

Τι **δεν** κάνει ο βοηθός: δεν πατά **Remove the old URL** και **Change the private URL** (δεν υπάρχουν ως ability: κάνουν να χαλάσει το URL που διαβάζει το Skroutz), δεν ξέρει και δεν γράφει σε απάντηση το τυχαίο κομμάτι, δεν ενεργοποιεί το ιδιωτικό URL χωρίς το ρητό ναι του πελάτη μετά το preview, δεν υπόσχεται ότι το Skroutz διαβάζει το νέο URL (το αλλάζει ο πελάτης στα marketplaces).

### Τι δεν μπορεί να κάνει ο βοηθός

- **Δεν μπορεί να ξεκινήσει δημιουργία του feed.** Δεν υπάρχει ability `generate-feed` (απόφαση: η δημιουργία είναι βαριά και δεν ξεκινά από MCP). Το κουμπί **Update XML feed**, το WP-CLI και το πρόγραμμα παραμένουν οι τρόποι.
- Δεν αλλάζει το επίπεδο πρόσβασης ούτε το `..._until` (`dc_not_changeable`), πεδία προϊόντων (EAN, διαθεσιμότητα, Skroutz Price) ή δεδομένα. Εξαίρεση: το `update-product-fields` (επίπεδο `read_changes`) αλλάζει μόνο το Skroutz outlet και το Expiration date προϊόντων και παραλλαγών.
- Δεν διορθώνει προϊόντα με άλλον τρόπο: οι custom abilities (`explain-product`, `preview-product-entry`, `get-skroutz-feed-rules`, `find-products-missing-data`, `get-generation-stats`, `list-setting-values`) μόνο διαβάζουν και λένε πού διορθώνεται κάθε πρόβλημα. Δεν ξεκινούν δημιουργία και δεν αλλάζουν το αρχείο feed.

### Τι δεν κάνει ο agent χωρίς άνθρωπο

- Δεν ανεβάζει το επίπεδο πρόσβασης. Το αποφασίζει ο πελάτης στη σελίδα.
- Δεν καλεί το `update-setting` με `preview_token` πριν ο άνθρωπος πει ρητά ναι στο preview, για κάθε αλλαγή χωριστά. Δεν ξαναχρησιμοποιεί token.
- Δεν αλλάζει χωρίς άνθρωπο ό,τι επηρεάζει τιμές και περιεχόμενο στο Skroutz: `global_markup`, `shipping_cost`, `free_shipping`, φίλτρα και modes, `availability`, `include_backorders`, καθώς και το `cron_hours` και το `monitor_email`.
- Δεν αλλάζει χωρίς ρητό ναι τα `season`, `size_fit`, `author`, `country_of_origin`: ένα `meta_key` βγάζει περιεχόμενο προϊόντος στο δημόσιο feed.
- Δεν αλλάζει χωρίς ρητό ναι τα `outlet` και `expiration_date` (ρυθμίσεις): η πηγή `meta` με `meta_key` βγάζει περιεχόμενο προϊόντος στο δημόσιο feed.
- Δεν ενεργοποιεί το `private_file_name` χωρίς ρητό ναι: πρώτα λέει στον πελάτη ότι μετά πρέπει να αλλάξει το feed URL σε Skroutz, BestPrice και κάθε marketplace. Δεν πατά (δεν μπορεί) **Remove the old URL** και **Change the private URL**, και δεν γράφει ούτε ζητά το τυχαίο κομμάτι του URL.
- Δεν αλλάζει χωρίς ρητό ναι το `specifications`: το preview πρέπει να δείχνει τα ονόματα των χαρακτηριστικών (`list-setting-values`), γιατί ένα χαρακτηριστικό, και κρυφό, βγαίνει στο δημόσιο feed.
- Δεν παρουσιάζει ποτέ μια αλλαγή του `update-product-fields` ως καταγεγραμμένη: δεν είναι στο change log. Λέει στον άνθρωπο ότι η αναίρεση γίνεται μόνο με νέα κλήση με τις προηγούμενες τιμές, και κρατά αυτές τις τιμές από το preview.
- Δεν καλεί το `update-product-fields` με `preview_token` πριν ο άνθρωπος δει το preview (γραμμές, `read_by_feed`, notices) και πει ρητά ναι, και δεν ξαναχρησιμοποιεί token. Αν το `read_by_feed` είναι `false`, το λέει: η τιμή αποθηκεύεται αλλά το feed δεν τη διαβάζει.
- Δεν χρησιμοποιεί το `update-product-fields` για εκατοντάδες προϊόντα (όριο 50 ανά κλήση): προτείνει ετικέτα και πηγή Product tag.
- Με `explain-product` και `preview-product-entry` λέει μόνο τι βρήκε και πού διορθώνεται. Δεν υπόσχεται ότι το feed άλλαξε: το αρχείο αλλάζει μόνο στην επόμενη δημιουργία, που ξεκινά άνθρωπος.
- Δεν παρουσιάζει μια προειδοποίηση ως λόγο που το προϊόν λείπει από το feed, ούτε τη γνώμη του για όνομα, κατηγορία, κατασκευαστή, χρώμα ή περιγραφή ως κανόνα του Skroutz. Δεν διορθώνει μόνος του τα πεδία του προϊόντος: το κάνει άνθρωπος.


## Τι χρειάζεται πάντα άνθρωπο

- Διαπιστευτήρια, πρόσβαση σε hosting ή cPanel/Plesk για server cron.
- Σβήσιμο του lock option σε παραγωγικό site ή οποιαδήποτε αλλαγή απευθείας στη βάση.
- Επαναφορά password-protected προϊόντων στο feed (φίλτρο, κώδικας).
- Αλλαγή των φίλτρων ή του custom κώδικα του feed.
- Υποβολή του feed στο Skroutz ή BestPrice και κάθε επικοινωνία μαζί τους.
- Οτιδήποτε μη αναστρέψιμο: απεγκατάσταση πρόσθετου, σβήσιμο αρχείων feed ή meta προϊόντων.
- Αύξηση του επιπέδου πρόσβασης AI (Off, Read only, Read and change settings, For 24 hours, Permanently): μόνο ο πελάτης στη σελίδα Digital Challenge → AI assistant.
- Τα κουμπιά **Remove the old URL** και **Change the private URL**, και κάθε αλλαγή του URL στο Skroutz, στο BestPrice και σε άλλα marketplaces (η αλλαγή του URL σε αυτά, και η επιστροφή στο παλιό όνομα με `php wp-cli option delete dicha_skroutz_feed_private_file_name dicha_skroutz_feed_file_key`, που δεν αναιρείται από τη σελίδα).
- Έναρξη δημιουργίας του feed: κουμπί, WP-CLI ή πρόγραμμα, ποτέ από AI ability.
- Η συγκατάθεση του πελάτη (ρητό ναι) για κάθε αλλαγή ρύθμισης από `update-setting` και για κάθε εφαρμογή του `update-product-fields`.
- Η επαλήθευση από το validator του Skroutz (`validator.skroutz.gr`) των νέων nodes `outlet` και `expiration_date`: δεν έχει γίνει.
