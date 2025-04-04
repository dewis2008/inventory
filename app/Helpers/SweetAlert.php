<?php
class SweetAlert
{
  public static function render()
  {
    $alert = '';

    // Add JavaScript to check for suppression flag - fixed with IIFE
    $alert .= "
    (function() {
      if (sessionStorage.getItem('suppressNextAlert')) {
        sessionStorage.removeItem('suppressNextAlert');
        return;
      }
    })();
    ";

    if (isset($_SESSION['swal_success']) && isset($_SESSION['swal_message'])) {
      $alert .= self::createAlert('success', $_SESSION['swal_message'], '#4CAF50');
      unset($_SESSION['swal_success']);
      unset($_SESSION['swal_message']);
    }

    if (isset($_SESSION['swal_error']) && isset($_SESSION['swal_message'])) {
      $alert .= self::createAlert('error', $_SESSION['swal_message'], '#d33');
      unset($_SESSION['swal_error']);
      unset($_SESSION['swal_message']);
    }

    return $alert;
  }

  private static function createAlert($icon, $message, $color)
  {
    return "
            Swal.fire({
                icon: '$icon',
                title: '" . ucfirst($icon) . "',
                text: '" . addslashes($message) . "',
                confirmButtonColor: '$color',
                timer: 8000,
                timerProgressBar: true,
                showConfirmButton: true,
                confirmButtonText: 'OK',
                allowOutsideClick: true
            });
        ";
  }
}
