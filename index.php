<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative:wght@400;700;900&family=Playfair+Display:ital,wght@0,400..900;1,400..900&family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900&display=swap"
    rel="stylesheet"
  />
  <title>HIS&HER Salon</title>
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Arial', sans-serif, georgia, 'Playfair Display';
    }
    nav {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 5px 20px;
      background: linear-gradient(90deg, #FFC5D3, #C061FF);
      position: fixed;
      width: 100%;
      top: 0;
      box-shadow: 0 2px 10px rgba(255, 255, 255, 0.1);
      z-index: 1000;
    }
    .nav-links a {
      margin-left: 20px;
      text-decoration: none;
      color: #fff;
    }
    .logo img {
      height: 50px;
      width: auto;
    }
    .hero {
      background-image: url('images/girl2.jpg');
      background-size: cover;
      background-position: center;
      background-repeat: no-repeat;
      height: 100vh;
      width: 100%;
      padding: 0 50px;
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: flex-start;
      box-sizing: border-box;
      text-align: left;
      color: #fff;
    }
    .hero h1 {
      font-size: 3.5em;
      margin-bottom: 20px;
      color: #fff;
      max-width: 600px;
      font-family: 'Cinzel Decorative', serif;
    }
    .hero p {
      font-size: 1.2em;
      max-width: 600px;
      margin-bottom: 30px;
      font-family: 'Axiforma', sans-serif;
    }
    .signup-section {
      padding: 80px 20px;
      background: #FFC5D3;
      text-align: center;
    }
    .signup-section h2 {
      font-size: 2.5em;
      margin-bottom: 20px;
      color: #fff;
      font-family: 'Playfair Display', serif;
    }
    .signup-form {
      max-width: 400px;
      margin: 0 auto;
      background-color: rgb(228, 214, 218);
      padding: 20px;
      border-radius: 10px;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }
    input {
      width: 100%;
      padding: 15px;
      margin: 10px 0;
      border: 1px solid #ddd;
      border-radius: 5px;
    }
    button {
      background: #C061FF;
      color: white;
      border: none;
      padding: 15px 40px;
      border-radius: 25px;
      margin: 20px 0;
      cursor: pointer;
      font-size: 1.1em;
      transition: background 0.3s ease;
    }
    button:hover {
      background: #8F788D;
    }
    .features {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 30px;
      padding: 80px 50px;
      max-width: 1200px;
      margin: 0 auto;
      background: #fff;
    }
    .feature {
      padding: 40px 20px;
      border-radius: 15px;
      background: #fff;
      box-shadow: 0 5px 25px rgba(192, 97, 255, 0.1);
      text-align: center;
      transition: transform 0.3s ease, box-shadow 0.3s ease;
      display: flex;
      flex-direction: column;
      align-items: center;
    }
    .feature:hover {
      transform: translateY(-10px);
      box-shadow: 0 5px 25px rgba(192, 97, 255, 0.4);
    }
    .feature-icon {
      font-size: 2.5em;
      color: #C061FF;
      margin-bottom: 20px;
      width: 80px;
      height: 80px;
      border-radius: 50%;
      background: rgba(192, 97, 255, 0.1);
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .feature h3 {
      color: #333;
      font-size: 1.3em;
      margin: 0;
      font-weight: 600;
    }
    @media (max-width: 768px) {
      .features {
        grid-template-columns: repeat(2, 1fr);
        padding: 50px 20px;
        gap: 20px;
      }
      .feature {
        padding: 30px 15px;
      }
      .feature-icon {
        font-size: 2em;
        width: 60px;
        height: 60px;
      }
      nav {
        padding: 20px;
      }
      .hero {
        height: 70vh;
        padding: 0 20px;
        align-items: center;
        text-align: center;
      }
      .hero h1 {
        font-size: 2em;
      }
      .hero h1, .hero p {
        max-width: 100%;
      }
    }
    @media (max-width: 480px) {
      .features {
        grid-template-columns: 1fr;
      }
      .hero {
        height: 60vh;
        padding: 0 10px;
        /* Optionally swap the background image on mobile */
        background-image: url('images/girl2-mobile.jpg');
      }
    }
    .testimonials {
      background: linear-gradient(90deg, #C061FF, #FF61A6);
      padding: 50px 0;
    }
    .testimonial {
      margin: 30px auto;
      max-width: 600px;
      text-align: center;
      font-style: italic;
      color: #fff;
    }
    .testimonial p {
      font-size: 1.2em;
      text-align: center;
    }
    footer {
      text-align: center;
      padding: 20px;
      background: linear-gradient(90deg, #C061FF, #FF61A6);
      color: white;
    }
  </style>
</head>
<body>
  <nav>
    <div class="logo">
      <a href="#hero"><img src="images/logo.png" alt="logo" /></a>
    </div>
    <div class="nav-links">
      <a href="#hero">Home</a>
      <a href="login.php">Login</a>
      <a href="register.php">Sign Up</a>
    </div>
  </nav>

  <section class="hero" id="hero">
    <h1>HIS & HER <br>SALON</h1>
    <p>
      Great Hair doesn't happen by chance<br />
      It happens by appointments
    </p>
    <button onclick="window.location.href='register.php'">Sign Up</button>
  </section>

  <!-- Testimonials Section -->
  <section class="testimonials">
    <div class="testimonial">
      <p>"Where style meets sophistication—because you deserve the best!"</p>
    </div>
  </section>

  <!-- Features Section -->
  <section class="features">
    <div class="feature">
      <div class="feature-icon">
        <i class="fa-solid fa-scissors"></i>
      </div>
      <h3>Haircuts & Styling</h3>
    </div>
    <div class="feature">
      <div class="feature-icon">
        <i class="fa-solid fa-palette"></i>
      </div>
      <h3>Color & Highlights</h3>
    </div>
    <div class="feature">
      <div class="feature-icon">
        <i class="fas fa-spa" aria-hidden="true"></i>
      </div>
      <h3>Spa Services</h3>
    </div>
    <div class="feature">
      <div class="feature-icon">
        <i class="fas fa-heart" aria-hidden="true"></i>
      </div>
      <h3>Beauty</h3>
    </div>
  </section>

  <footer>
    <p>2025-2026 His and Her Salon<br />Privacy-Terms</p>
  </footer>

  <script>
    function handleSignup() {
      alert('Thank you for signing up! We will contact you shortly.');
      document.querySelector('.signup-form').reset();
    }

    function scrollToForm() {
      document.querySelector('.signup-section').scrollIntoView({
        behavior: 'smooth'
      });
    }

    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
      anchor.addEventListener('click', function (e) {
        e.preventDefault();
        document.querySelector(this.getAttribute('href')).scrollIntoView({
          behavior: 'smooth'
        });
      });
    });
  </script>
</body>
</html>