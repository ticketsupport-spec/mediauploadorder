# Ordered Media Upload

A WordPress plugin for uploading media in a chosen order. It adds **Media > Ordered Upload**, where you can drop or select files and arrange the upload queue.

## Installation

1. Copy this repository into `wp-content/plugins/ordered-media-upload`.
2. Activate **Ordered Media Upload** in WordPress.
3. Open **Media > Ordered Upload**, add files, arrange the queue, and select **Upload files**.

The uploader is available only in wp-admin to administrators (or multisite super admins) with both `manage_options` and `upload_files` capabilities. It does not change access to WordPress's standard uploader.

The queue follows the order supplied by your browser; operating systems and browsers may not report selected or dropped files in the order you expect. Check and adjust the queue before uploading. The move buttons work with a keyboard.

Files are uploaded one at a time from the top of the queue downward. Their original filenames are passed to WordPress, which may change them to resolve filename conflicts or apply its usual sanitization. WordPress normally displays the newest media first, so the Media Library may show these files in reverse upload order; the plugin does not change library sorting. Simultaneous uploads by others can also interleave with your files.

The plugin uses WordPress's normal upload endpoint, permissions, file type and size restrictions, and media processing. Uploading stops on an error; retry to continue without intentionally re-uploading completed files. If the connection fails after the server has received a file, check the library before retrying because the result may be unknown and a retry could create a duplicate. Resetting the queue does not remove previously uploaded files.
