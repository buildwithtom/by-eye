# By Eye

A private A/B image review room built with PHP, SQLite and vanilla JavaScript. No accounts, Composer dependencies or frontend build.

## Run on your Mac

Install PHP with `brew install php` if needed. From the extracted folder run `./start.sh` and open http://localhost:8000. PHP 8.1 or newer, PDO SQLite and GD with JPEG, PNG and WebP support are required. Enable EXIF for automatic JPEG orientation.

## Try a vote

1. Upload two still images, set a question and give each version a private label.
2. Keep the creator link. Anyone holding it can close voting.
3. Open the voting link in another browser. Compare the images, vote and optionally leave a comment.
4. Refresh turnout in the control room. Close voting to reveal the labeled images, counts and comments on the voting link.

To test on phones connected to the same Wi-Fi, start with `HOST=0.0.0.0 ./start.sh`. Open the app using your Mac's LAN address and port 8000 before copying links. On typical Wi-Fi setups, `ipconfig getifaddr en0` prints the Mac's address. The Mac must remain awake with the server running.

## Hosting and storage

For public links, use a PHP web host with HTTPS and a persistent disk. Set the document root to `public/`, keep `app.php` and `var/` outside that root, and make `var/` writable by PHP. Match the upload and memory limits in start.sh. The built-in PHP server is for local development.

The SQLite file in `var/` contains the comparisons, processed images, votes and creator keys. Back it up privately. Override the location with BY_EYE_DATA if needed. Uploads are re-encoded to WebP and sized to a maximum long edge of 2400 pixels. The app accepts stills up to 6 MB and 16 megapixels. Original filenames and metadata are discarded.

Votes use a browser cookie. Clearing cookies or switching browsers allows another vote. Closing is final. Creation is open to visitors of the installation. For a private team deployment, restrict access to that team at the hosting layer.
