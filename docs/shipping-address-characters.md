# Shipping Address Characters

Carrier label printers often cannot print Chinese, Cyrillic, Arabic or accented letters, and an address transliterated by the store can be wrong. This module makes the shopper enter an address that prints. **Off by default.**

## What the shopper sees

A message under the field as soon as they type a character that is not allowed. It names the characters and disappears when they are gone. The order cannot be placed before that.

![Shipping address step with a message under first name, last name and city that names the characters](images/address-characters-error.png)

What the shopper typed is never changed, converted or cleared.

The server checks the address again before payment. An order sent straight to the Store API gets an HTTP 400 response that names the fields and the characters.

## Which fields are checked

First name, last name, company, both address lines, city and postcode of the **shipping** address, plus the state or region in countries where it is typed rather than picked from a list.

Not checked: the billing address, email, phone and order notes. An order collected by local pickup is not checked, because it gets no label.

## Which characters are allowed

| | Characters |
|---|---|
| Always | `A` to `Z`, `a` to `z`, `0` to `9`, space, and <code>. , ' " - / # & ( ) : ; + @ ! %</code> |
| With **Also allow curly apostrophes and quotes**, on by default | Also `’ ‘ “ ”`, which phones type by themselves in names like `O’Neil` |
| With **Also allow accented Latin letters** | Also the letters of the Unicode blocks Latin-1 Supplement, Latin Extended-A and Latin Extended-B, such as `é ñ ü ß ø ł ő ș º ª` |
| Never | All other scripts, emoji, other symbols such as `—` and `…`, and control or invisible characters |

## Settings

![Settings of the Shipping Address Characters module](images/settings-address-characters.png)

| Setting | What it does |
|---|---|
| **Enabled** | Turns the check on |
| **Also allow accented Latin letters** | Accepts letters with accents as listed above. Default off. Turn it on only if your label software prints them; if you do, change the message too |
| **Also allow curly apostrophes and quotes (’ ‘ “ ”)** | Accepts these four characters. Default on. The address is saved exactly as typed, so turn it off if your label software cannot print them; shoppers then have to type straight ones |
| **Checkout message** | The text before the characters. Default: "Please enter your shipping address using English letters and numbers only. Our shipping labels cannot print other characters." |

## Known limits

- The message under the field is a small script on the checkout page. If a browser does not run it, the shopper sees the server's message after clicking **Place Order**.
- Text pasted from another app can contain invisible characters. The message names them by code, such as `U+200B`. The shopper can delete the field and type it again.
- Vietnamese letters with two marks, such as `ế`, are outside the allowed blocks even when accented letters are on. So are accents stored as separate characters.
