# Shipping Address Characters

Carrier label printers often cannot print Chinese, Cyrillic, Arabic or accented letters, and an address transliterated by the store can be wrong. This module makes the shopper enter an address that prints. **Off by default.**

## What the shopper sees

When the shopper clicks **Place Order** and the shipping address contains other characters, the order is refused before payment. The message appears in the **Shipping address** step and names the fields to correct:

![Shipping address step with an error naming first name, last name and city](images/address-characters-error.png)

What the shopper typed is never changed or converted. They correct the fields and place the order again.

An order sent straight to the Store API gets the same check and an HTTP 400 response.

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
| **Checkout message** | The text before the field names. Default: "Please enter your shipping address using English letters and numbers only. Our shipping labels cannot print other characters." |

## Known limits

- The error comes when the order is placed, not while typing, and appears above the address fields rather than under each one. WooCommerce has no server-side way to attach an error to one of its own address fields.
- Text pasted from another app can contain invisible characters. If an address looks right but is refused, the shopper should delete the named field and type it again.
- Vietnamese letters with two marks, such as `ế`, are outside the allowed blocks even when accented letters are on. So are accents stored as separate characters.
